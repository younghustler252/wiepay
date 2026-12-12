// Puts a country code picker in front of any phone field marked data-phone.
// The visible field holds the national number; a hidden field with the
// original name carries the full +code number the server reads. Without this
// script the field still works as a plain box where the full number is typed.
(function () {
    var DIALS = 'NG234 GH233 KE254 ZA27 UG256 TZ255 RW250 CM237 SN221 CI225 ET251 EG20 MA212 DZ213 TN216 AO244 ZM260 ZW263 BJ229 TG228 NE227 ML223 BF226 GM220 SL232 LR231 GN224 GW245 CV238 MR222 TD235 CF236 CG242 CD243 GA241 GQ240 ST239 BI257 MW265 MZ258 NA264 BW267 LS266 SZ268 MG261 MU230 SC248 KM269 DJ253 SO252 ER291 SS211 SD249 LY218 ' +
        'US1 CA1 GB44 IE353 FR33 DE49 ES34 PT351 IT39 NL31 BE32 CH41 AT43 SE46 NO47 DK45 FI358 IS354 PL48 CZ420 SK421 HU36 RO40 BG359 GR30 HR385 SI386 RS381 BA387 ME382 MK389 AL355 XK383 LV371 LT370 EE372 UA380 BY375 MD373 RU7 KZ7 TR90 CY357 MT356 LU352 LI423 MC377 AD376 SM378 VA379 GE995 AM374 AZ994 ' +
        'AE971 SA966 QA974 KW965 BH973 OM968 JO962 LB961 IL972 PS970 IQ964 IR98 SY963 YE967 AF93 PK92 IN91 BD880 LK94 NP977 BT975 MV960 CN86 HK852 MO853 TW886 JP81 KR82 KP850 MN976 VN84 TH66 LA856 KH855 MM95 MY60 SG65 ID62 PH63 BN673 TL670 UZ998 TM993 TJ992 KG996 ' +
        'AU61 NZ64 FJ679 PG675 SB677 VU678 WS685 TO676 KI686 NR674 TV688 MH692 FM691 PW680 ' +
        'MX52 GT502 BZ501 SV503 HN504 NI505 CR506 PA507 CU53 HT509 DO1809 JM1876 PR1787 TT1868 BS1242 BB1246 AG1268 DM1767 GD1473 KN1869 LC1758 VC1784 CO57 VE58 EC593 PE51 BO591 CL56 AR54 UY598 PY595 BR55 GY592 SR597';

    var countries = DIALS.split(' ').map(function (item) {
        return { iso: item.slice(0, 2), dial: item.slice(2) };
    });

    var names = null;
    try { names = new Intl.DisplayNames(['en'], { type: 'region' }); } catch (e) { names = null; }

    countries.forEach(function (c) {
        var name = null;
        try { name = names ? names.of(c.iso) : null; } catch (e) { name = null; }
        c.name = name && name !== c.iso ? name : c.iso;
        c.flag = String.fromCodePoint.apply(null, c.iso.split('').map(function (ch) { return 127397 + ch.charCodeAt(0); }));
    });

    var ordered = countries.slice().sort(function (a, b) {
        if (a.iso === 'NG') { return -1; }
        if (b.iso === 'NG') { return 1; }
        return a.name.localeCompare(b.name);
    });

    // Longest code first, so +1268 is Antigua and not the United States.
    var byLength = countries.slice().sort(function (a, b) { return b.dial.length - a.dial.length; });

    function split(value) {
        var digits = String(value || '').replace(/[^\d+]/g, '');

        if (digits.charAt(0) !== '+') {
            return { iso: 'NG', national: digits.replace(/^234/, '').replace(/^0+/, '') };
        }

        digits = digits.slice(1);
        for (var i = 0; i < byLength.length; i++) {
            if (digits.indexOf(byLength[i].dial) === 0) {
                return { iso: byLength[i].iso, national: digits.slice(byLength[i].dial.length) };
            }
        }

        return { iso: 'NG', national: digits };
    }

    function enhance(input) {
        if (input.dataset.phoneReady) { return; }
        input.dataset.phoneReady = '1';

        var name = input.name;
        var start = split(input.value);
        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = name;
        input.removeAttribute('name');
        input.removeAttribute('autocomplete');
        input.setAttribute('autocomplete', 'tel-national');

        var select = document.createElement('select');
        select.className = 'input w-auto shrink-0 px-2';
        select.setAttribute('aria-label', 'Country code');
        select.style.maxWidth = '6.5rem';
        ordered.forEach(function (c) {
            var option = document.createElement('option');
            option.value = c.iso;
            option.dataset.long = c.flag + ' ' + c.name + ' +' + c.dial;
            option.dataset.short = c.flag + ' +' + c.dial;
            option.textContent = option.dataset.short;
            select.appendChild(option);
        });
        select.value = start.iso;

        function labels(long) {
            Array.prototype.forEach.call(select.options, function (o) {
                o.textContent = long ? o.dataset.long : o.dataset.short;
            });
        }

        function sync() {
            var dial = countries.filter(function (c) { return c.iso === select.value; })[0].dial;
            var national = input.value.replace(/\D/g, '').replace(/^0+/, '');
            hidden.value = national ? '+' + dial + national : '';
        }

        select.addEventListener('mousedown', function () { labels(true); });
        select.addEventListener('focus', function () { labels(true); });
        select.addEventListener('change', function () { labels(false); sync(); input.focus(); });
        select.addEventListener('blur', function () { labels(false); });
        input.addEventListener('input', sync);

        // The icon some forms draw inside the box would sit under the picker.
        var icon = input.parentNode.querySelector('.fa-phone');
        if (icon) { icon.style.display = 'none'; }
        input.className = input.className.replace(/\bpl-11\b/, '');

        var row = document.createElement('div');
        row.className = 'flex gap-2';
        input.parentNode.insertBefore(row, input);
        row.appendChild(select);
        row.appendChild(input);
        row.appendChild(hidden);

        input.value = start.national;
        input.placeholder = start.iso === 'NG' ? '803 123 4567' : 'Phone number';
        select.addEventListener('change', function () {
            input.placeholder = select.value === 'NG' ? '803 123 4567' : 'Phone number';
        });
        sync();
    }

    function init() {
        document.querySelectorAll('input[data-phone]').forEach(enhance);
    }

    document.addEventListener('DOMContentLoaded', init);
    document.addEventListener('softnav:load', init);
    if (document.readyState !== 'loading') { init(); }
})();
