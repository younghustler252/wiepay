<?php

function Product_sortOptions()
{
        return [
            'latest' => 'Newest first',
            'price_desc' => 'Price: high to low',
            'price_asc' => 'Price: low to high',
            'name_asc' => 'Name: A to Z',
            'name_desc' => 'Name: Z to A',
        ];
    }

function Product_statuses()
{
        return [
            'published' => 'Published',
            'unpublished' => 'Hidden by moderation',
        ];
    }

// Purpose filters replace the old purpose string: catalogue for listings,// lookup for storefront finds, admin for the back office list.
function Product_catalogueFilter(?array $request = null)
{
        return apply_filter(new ProductCatalogueFilter($request));
    }

function Product_lookupFilter(?array $request = null)
{
        return apply_filter(new ProductLookupFilter($request !== null ? $request : []));
    }

function Product_adminFilter(?array $request = null)
{
        return apply_filter(new ProductAdminFilter($request !== null ? $request : []));
    }

function Product_selectFrom()
{
        return Product_lookupFilter()->selectFromSql();
    }

// The one place that decides what a customer is allowed to see. A product is// public when it is published and either belongs to the platform or to a// merchant whose KYC is approved, which is what makes blacklisting bite// without touching a single product row. The merchant half still needs the// merchants join that Merchant contributes on the lookup filter.
function Product_publicConditions()
{
        return [
            'sql' => ["products.status = ?", "(products.merchant_id IS NULL OR merchants.status = ?)"],
            'params' => ['published', 'approved'],
        ];
    }

// Pass null to let ProductCatalogueFilter read $_REQUEST; pass a fixed array// for home/related. SQL assembly lives on the filter; paging in db_paginate.
function Product_paginate(?array $request = null, int $perPage = 9)
{
        $filter = Product_catalogueFilter($request);

        $paged = db_paginate(
            $filter->build(),
            $filter->params(),
            $perPage,
            (int) ($filter->request['page'] ?? 0)
        );

        $products = $paged['rows'];
        $ids = [];
        foreach ($products as $product){
            $ids[] = (int) $product['id'];
        }

        return [
            'products' => $products,
            'images' => ProductImage_primaryForProducts($ids),
            // One query for the whole page, so a grid of nine products does not
            // become nine more trips to count their reviews.
            'ratings' => Review_summaryForProducts($ids),
            'total' => $paged['total'],
            'page' => $paged['page'],
            'pages' => $paged['pages'],
            'per_page' => $paged['per_page'],
            'search' => $filter->search,
            'category_id' => $filter->categoryId,
            'sort' => $filter->sort,
            'min_price' => $filter->minPrice,
            'max_price' => $filter->maxPrice,
            'merchant' => $filter->merchant,
        ];
    }

// Other products in the same category as the one on the detail page. The// product being viewed is left out so the section never points at itself.
function Product_relatedInCategory(int $categoryId, int $excludeId, int $limit = 4)
{
        if ($categoryId < 1 || $limit < 1){
            return [
                'products' => [],
                'images' => [],
                'ratings' => [],
                'total' => 0,
                'page' => 1,
                'pages' => 1,
                'per_page' => 0,
                'search' => '',
                'category_id' => $categoryId,
                'sort' => 'latest',
                'min_price' => 0.0,
                'max_price' => 0.0,
                'merchant' => '',
            ];
        }

        return Product_paginate([
            'category_id' => $categoryId,
            'exclude_id' => $excludeId,
            'sort' => 'latest',
            'page' => 1,
        ], $limit);
    }

// What the shopper is allowed to filter by: the price the cheapest and the// dearest visible product carry. Handing these back with the listing means a// filter form can suggest a range that will actually return something.
function Product_priceRange()
{
        $public = Product_publicConditions();

        $row = db_fetch(
            "SELECT MIN(products.price) AS lowest, MAX(products.price) AS highest"
            . " FROM products LEFT JOIN merchants ON merchants.id = products.merchant_id"
            . " WHERE " . implode(" AND ", $public['sql']),
            $public['params']
        );

        return [
            'lowest' => (float) ($row['lowest'] ?? 0),
            'highest' => (float) ($row['highest'] ?? 0),
        ];
    }

// Only merchants with something on the shelf, so searching by a name the// listing offers can never come back empty.
function Product_sellingMerchants()
{
        $public = Product_publicConditions();

        return db_fetch_all(
            "SELECT merchants.id, merchants.business_name, COUNT(products.id) AS product_count"
            . " FROM merchants INNER JOIN products ON products.merchant_id = merchants.id"
            . " WHERE " . implode(" AND ", $public['sql'])
            . " GROUP BY merchants.id, merchants.business_name"
            . " ORDER BY merchants.business_name ASC",
            $public['params']
        );
    }

function Product_findBySlug(string $slug)
{
        $filter = Product_lookupFilter();
        $public = Product_publicConditions();
        $params = $filter->params();
        $params[] = $slug;
        foreach ($public['params'] as $param){
            $params[] = $param;
        }

        return db_fetch(
            $filter->selectFromSql() . " WHERE products.slug = ? AND " . implode(" AND ", $public['sql']),
            $params
        );
    }

// Back office and merchant views read everything, including what the// storefront is hiding.
function Product_findBySlugIncludingHidden(string $slug)
{
        $filter = Product_lookupFilter();
        $params = $filter->params();
        $params[] = $slug;

        return db_fetch($filter->selectFromSql() . " WHERE products.slug = ?", $params);
    }

function Product_findById(int $id)
{
        return db_fetch("SELECT * FROM products WHERE id = ?", [$id]);
    }

function Product_findByIdWithMerchant(int $id)
{
        $filter = Product_lookupFilter();
        $params = $filter->params();
        $params[] = $id;

        return db_fetch($filter->selectFromSql() . " WHERE products.id = ?", $params);
    }

// Buying paths use these so a product that is hidden from the storefront// cannot be added to a cart or carried through a checkout.
function Product_findPublicById(int $id)
{
        $filter = Product_lookupFilter();
        $public = Product_publicConditions();
        $params = $filter->params();
        $params[] = $id;
        foreach ($public['params'] as $param){
            $params[] = $param;
        }

        return db_fetch(
            $filter->selectFromSql() . " WHERE products.id = ? AND " . implode(" AND ", $public['sql']),
            $params
        );
    }

function Product_findManyPublic(array $ids)
{
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (empty($ids)){
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $filter = Product_lookupFilter();
        $public = Product_publicConditions();
        $params = $filter->params();
        foreach ($ids as $id){
            $params[] = $id;
        }
        foreach ($public['params'] as $param){
            $params[] = $param;
        }

        return db_fetch_all(
            $filter->selectFromSql() . " WHERE products.id IN ({$placeholders}) AND " . implode(" AND ", $public['sql']),
            $params
        );
    }

function Product_findMany(array $ids)
{
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (empty($ids)){
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        return db_fetch_all("SELECT * FROM products WHERE id IN ({$placeholders})", $ids);
    }

// Counted with a subquery so the visibility rules can reach the merchants// table without depending on join order.
function Product_categories()
{
        $public = Product_publicConditions();

        return db_fetch_all(
            "SELECT categories.*, ("
            . " SELECT COUNT(*) FROM products"
            . " LEFT JOIN merchants ON merchants.id = products.merchant_id"
            . " WHERE products.category_id = categories.id AND " . implode(" AND ", $public['sql'])
            . ") AS product_count"
            . " FROM categories ORDER BY categories.name ASC",
            $public['params']
        );
    }

function Product_categoryBySlug(string $slug)
{
        return db_fetch("SELECT * FROM categories WHERE slug = ?", [$slug]);
    }

function Product_allCategories()
{
        return db_fetch_all("SELECT * FROM categories ORDER BY name ASC");
    }

// The product being renamed is left out of the comparison, or saving a name// it already has would collide with itself and pick up a -2.
function Product_slugFor(string $name, int $ignoreId = 0)
{
        $base = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
        if ($base === ''){
            $base = 'product';
        }

        $candidate = $base;
        $suffix = 2;
        while (db_fetch("SELECT id FROM products WHERE slug = ? AND id <> ?", [$candidate, $ignoreId]) !== null){
            $candidate = $base . '-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }

// What a listing has to say for itself, whether it is being written for the// first time or corrected afterwards. Both paths read the same rules from// here, so an edit cannot save something a new listing would have refused.
function Product_clean(array $details)
{
        $name = new ProductName((string) ($details['name'] ?? ''));
        $description = new ProductDescription((string) ($details['description'] ?? ''));
        $price = new ProductPrice((float) ($details['price'] ?? 0));
        $oldPrice = new PreviousPrice((float) ($details['old_price'] ?? 0));
        $stock = new StockCount((int) ($details['stock'] ?? 0));
        $categoryId = (int) ($details['category_id'] ?? 0);

        if (db_fetch("SELECT id FROM categories WHERE id = ?", [$categoryId]) === null){
            throw new Exception("Choose a category for the product");
        }

        // Leaving it empty means the product is simply not on sale. Setting it at
        // or below what the product costs today would advertise a saving nobody
        // is making, which is the one thing this field must not be able to say.
        if ($oldPrice->value() > 0 && $oldPrice->value() <= $price->value()){
            throw new Exception("A previous price has to be above the price you are selling at");
        }

        return [
            'name' => $name->value(),
            'description' => $description->value(),
            'category_id' => $categoryId,
            'price' => $price->value(),
            'old_price' => $oldPrice->value(),
            'stock' => $stock->value(),
        ];
    }

// What the previous price means beside the current one. The whole rule lives// here so the product page, the cards and anything a module adds later all// read the same discount rather than each working one out.
function Product_saving(array $product)
{
        $price = (float) ($product['price'] ?? 0);
        $oldPrice = (float) ($product['old_price'] ?? 0);

        if ($oldPrice <= $price || $price <= 0){
            return ['on_sale' => false, 'old_price' => 0.0, 'amount' => 0.0, 'percent' => 0];
        }

        $amount = $oldPrice - $price;

        return [
            'on_sale' => true,
            'old_price' => $oldPrice,
            'amount' => $amount,
            // Rounded to whole points, because "23% off" is what a shopper reads
            // and 22.7% is not more true at the till.
            'percent' => (int) round($amount / $oldPrice * 100),
        ];
    }

// A merchantId of 0 means the platform is listing the product itself, which// the schema stores as a null merchant_id and the storefront credits to the// platform's own name. Validation is identical either way.
function Product_create(array $details, int $merchantId = 0)
{
        $clean = Product_clean($details);

        db_query(
            "INSERT INTO products (merchant_id, category_id, name, slug, description, price, old_price, stock, status, created_at)"
            . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $merchantId > 0 ? $merchantId : null,
                $clean['category_id'],
                $clean['name'],
                Product_slugFor($clean['name']),
                $clean['description'],
                $clean['price'],
                $clean['old_price'],
                $clean['stock'],
                'published',
                date('Y-m-d H:i:s'),
            ]
        );

        $id = (int) db_insert_id();

        do_action(new ProductCreatedHook($id, $merchantId, $clean['name'], $clean['price']));

        return $id;
    }

// Correcting a listing. Who is allowed to correct which product is the// caller's business — a merchant may only reach their own, the back office// only the platform's — and this refuses to be the place where that is// decided, so it writes nothing that decides it either: merchant_id, status// and created_at are not touched. A product a moderator hid stays hidden// however many times its owner rewrites the description.
function Product_update(int $id, array $details, int $adminId = 0)
{
        $product = Product_findById($id);

        if ($product === null){
            throw new Exception("That product is not on record");
        }

        $clean = Product_clean($details);

        // The address only moves when the name does. Editing a price should not
        // quietly break every link anybody has saved to the product.
        $slug = $product['name'] === $clean['name'] ? $product['slug'] : Product_slugFor($clean['name'], $id);

        db_query(
            "UPDATE products SET category_id = ?, name = ?, slug = ?, description = ?, price = ?, old_price = ?, stock = ? WHERE id = ?",
            [
                $clean['category_id'],
                $clean['name'],
                $slug,
                $clean['description'],
                $clean['price'],
                $clean['old_price'],
                $clean['stock'],
                $id,
            ]
        );

        $changed = Product_changes($product, $clean);

        if (!empty($changed)){
            Moderation_log($adminId, 'product', $id, 'updated', implode(', ', $changed) . ' changed');
        }

        do_action(new ProductUpdatedHook(
            $id,
            (int) $product['merchant_id'],
            $clean['name'],
            (float) $clean['price'],
            $changed
        ));

        return Product_findById($id);
    }

// Which fields actually moved, for the log and for anything listening. Money// and stock are compared as numbers, because "5000.00" and "5000" are the// same price written two ways.
function Product_changes(array $product, array $clean)
{
        $changed = [];

        if ($product['name'] !== $clean['name']){
            $changed[] = 'name';
        }

        if ($product['description'] !== $clean['description']){
            $changed[] = 'description';
        }

        if ((int) $product['category_id'] !== $clean['category_id']){
            $changed[] = 'category';
        }

        if ((float) $product['price'] !== $clean['price']){
            $changed[] = 'price';
        }

        if ((float) $product['old_price'] !== $clean['old_price']){
            $changed[] = 'previous price';
        }

        if ((int) $product['stock'] !== $clean['stock']){
            $changed[] = 'stock';
        }

        return $changed;
    }

function Product_createForMerchant(int $merchantId, array $details)
{
        if ($merchantId < 1){
            throw new Exception("A merchant product needs a merchant");
        }

        return Product_create($details, $merchantId);
    }

function Product_createForPlatform(array $details)
{
        return Product_create($details);
    }

// Columns the blank CSV template and the importer agree on. Slug, status and// merchant are owned by Core, so they are not accepted from the file.
function Product_csvHeaders()
{
        return ['name', 'description', 'category_slug', 'price', 'old_price', 'stock'];
    }

function Product_csvMimes()
{
        $config = load_config('uploads');
        $mimes = $config['csv_mimes'] ?? ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'];

        return is_array($mimes) ? $mimes : ['text/csv', 'text/plain'];
    }

function Product_maxCsvRows()
{
        $config = load_config('uploads');
        $limit = (int) ($config['max_csv_rows'] ?? 500);

        return $limit > 0 ? $limit : 500;
    }

// A downloadable guide: header row plus one sample the importer would accept// when that category slug exists. Callers set Content-Disposition themselves.
function Product_csvTemplate()
{
        $headers = Product_csvHeaders();
        $sample = [
            'Aurora Sample Phone',
            'A short description of the product for the storefront.',
            'phones',
            '250000',
            '280000',
            '10',
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $headers, ',', '"', '\\');
        fputcsv($handle, $sample, ',', '"', '\\');
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv === false ? '' : $csv;
    }

function Product_importForPlatform(array $file)
{
        return Product_importFromCsv($file, 0);
    }

function Product_importForMerchant(int $merchantId, array $file)
{
        if ($merchantId < 1){
            throw new Exception("A merchant product needs a merchant");
        }

        return Product_importFromCsv($file, $merchantId);
    }

// Reads an uploaded CSV without storing it, creates each valid row through// create(), and reports line-level failures so one bad row does not undo the rest.
function Product_importFromCsv(array $file, int $merchantId = 0)
{
        $rows = Product_parseCsvUpload($file);
        $created = [];
        $errors = [];

        foreach ($rows as $line => $row){
            try {
                $id = Product_create(Product_detailsFromCsvRow($row), $merchantId);
                $created[] = $id;
            } catch (Exception $e) {
                $errors[] = [
                    'line' => $line,
                    'message' => $e->getMessage(),
                ];
            }
        }

        do_action(new ProductBulkImportedHook(
            $merchantId,
            count($created),
            count($errors),
            $errors
        ));

        return [
            'created' => $created,
            'errors' => $errors,
            'created_count' => count($created),
            'failed_count' => count($errors),
            'row_count' => count($rows),
        ];
    }

function Product_parseCsvUpload(array $file)
{
        Upload_inspect($file, Product_csvMimes(), false);

        $handle = fopen($file['tmp_name'], 'r');
        if ($handle === false){
            throw new Exception("That CSV could not be read");
        }

        $header = fgetcsv($handle, 0, ',', '"', '\\');
        if ($header === false){
            fclose($handle);
            throw new Exception("That CSV is empty");
        }

        $header = Product_normalizeCsvHeader($header);
        $expected = Product_csvHeaders();
        if ($header !== $expected){
            fclose($handle);
            throw new Exception(
                "Use the template headers: " . implode(', ', $expected)
            );
        }

        $rows = [];
        $line = 1;
        $limit = Product_maxCsvRows();

        while (($cells = fgetcsv($handle, 0, ',', '"', '\\')) !== false){
            $line++;
            if (Product_csvRowEmpty($cells)){
                continue;
            }

            if (count($rows) >= $limit){
                fclose($handle);
                throw new Exception("Keep the CSV to {$limit} product rows or fewer");
            }

            if (count($cells) < count($expected)){
                $cells = array_pad($cells, count($expected), '');
            }

            $row = [];
            foreach ($expected as $index => $name){
                $row[$name] = isset($cells[$index]) ? trim((string) $cells[$index]) : '';
            }
            $rows[$line] = $row;
        }

        fclose($handle);

        if (empty($rows)){
            throw new Exception("That CSV has a header but no product rows");
        }

        return $rows;
    }

function Product_normalizeCsvHeader(array $header)
{
        $normalized = [];
        foreach ($header as $index => $cell){
            $cell = trim((string) $cell);
            if ($index === 0){
                $cell = preg_replace('/^\xEF\xBB\xBF/', '', $cell);
            }
            $normalized[] = strtolower($cell);
        }

        return $normalized;
    }

function Product_csvRowEmpty(array $cells)
{
        foreach ($cells as $cell){
            if (trim((string) $cell) !== ''){
                return false;
            }
        }

        return true;
    }

function Product_detailsFromCsvRow(array $row)
{
        return [
            'name' => $row['name'] ?? '',
            'description' => $row['description'] ?? '',
            'category_id' => Product_categoryIdFromCsvRow($row),
            'price' => $row['price'] ?? 0,
            'old_price' => ($row['old_price'] ?? '') === '' ? 0 : ($row['old_price'] ?? 0),
            'stock' => ($row['stock'] ?? '') === '' ? 0 : ($row['stock'] ?? 0),
        ];
    }

function Product_categoryIdFromCsvRow(array $row)
{
        $slug = trim((string) ($row['category_slug'] ?? ''));
        if ($slug === ''){
            throw new Exception("Give each row a category_slug");
        }

        $match = Category_findBySlug($slug);
        if ($match === null){
            throw new Exception("Unknown category_slug \"{$slug}\"");
        }

        return (int) $match['id'];
    }

function Product_ownedList(string $condition, array $params, int $limit)
{
        $limit = (int) $limit;

        return db_fetch_all(
            "SELECT products.*, categories.name AS category_name,"
            . " (SELECT COUNT(*) FROM product_images WHERE product_images.product_id = products.id) AS image_count,"
            . " (SELECT COUNT(*) FROM product_images WHERE product_images.product_id = products.id AND product_images.status = 'flagged') AS flagged_count"
            . " FROM products LEFT JOIN categories ON categories.id = products.category_id"
            . " WHERE " . $condition
            . " ORDER BY products.id DESC LIMIT {$limit}",
            $params
        );
    }

function Product_forMerchant(int $merchantId, int $limit = 100)
{
        return Product_ownedList("products.merchant_id = ?", [$merchantId], $limit);
    }

function Product_forPlatform(int $limit = 100)
{
        return Product_ownedList("products.merchant_id IS NULL", [], $limit);
    }

// Used where a caller must be sure it is not touching a merchant's product.
function Product_findPlatformById(int $id)
{
        $filter = Product_lookupFilter();
        $params = $filter->params();
        $params[] = $id;

        return db_fetch(
            $filter->selectFromSql() . " WHERE products.id = ? AND products.merchant_id IS NULL",
            $params
        );
    }

function Product_adminList(string $status = '', int $merchantId = 0, string $keyword = '', int $limit = 100)
{
        $limit = (int) $limit;
        $filter = Product_adminFilter([
            'q' => $keyword,
        ]);

        if ($status !== ''){
            $filter->addWhere('products.status = ?', [$status]);
        }

        if ($merchantId > 0){
            $filter->addWhere('products.merchant_id = ?', [$merchantId]);
        }

        if (trim($keyword) !== ''){
            $filter->addWhere('products.name LIKE ?', ['%' . trim($keyword) . '%']);
        }

        $sql = $filter->selectFromSql();
        if ($filter->hasWheres()){
            $sql .= ' WHERE ' . $filter->whereSql();
        }

        return db_fetch_all(
            $sql . " ORDER BY products.id DESC LIMIT {$limit}",
            $filter->params()
        );
    }

function Product_setStatus(int $id, string $status, int $adminId, string $note = '')
{
        if (!isset(Product_statuses()[$status])){
            throw new Exception("{$status} is not a product status");
        }

        if (Product_findById($id) === null){
            throw new Exception("That product is not on record");
        }

        db_query("UPDATE products SET status = ? WHERE id = ?", [$status, $id]);

        Moderation_log($adminId, 'product', $id, $status == 'published' ? 'published' : 'unpublished', $note);

        return Product_findById($id);
    }

function Product_countHiddenByBlacklist()
{
        return db_count(
            "SELECT products.id FROM products INNER JOIN merchants ON merchants.id = products.merchant_id"
            . " WHERE merchants.status = ?",
            ['blacklisted']
        );
    }

// Shop listing chrome: what the filter form needs beside the paginated result.
function Product_ProductsViewFilter(ProductsViewFilter $filter)
{
        $categories = Product_categories();
        $illustrated = [];
        foreach ($categories as $row){
            if (($row['image_path'] ?? '') !== ''){
                $illustrated[] = $row;
            }
        }

        $filter->setCategories($categories)
            ->setIllustratedCategories($illustrated)
            ->setMerchants(Product_sellingMerchants())
            ->setPriceRange(Product_priceRange())
            ->setSortOptions(Product_sortOptions());
    }

// Plain-language summary above the product grid. ShopModule passes the// paginate result; the template only escapes and echoes.
function Product_listingSummary(array $result)
{
        $total = (int) ($result['total'] ?? 0);
        $text = $total . ' product' . ($total == 1 ? '' : 's');

        $search = trim((string) ($result['search'] ?? ''));
        if ($search !== ''){
            $text .= ' matching "' . $search . '"';
        }

        $merchant = trim((string) ($result['merchant'] ?? ''));
        if ($merchant !== ''){
            $text .= ' sold by "' . $merchant . '"';
        }

        $minPrice = (float) ($result['min_price'] ?? 0);
        $maxPrice = (float) ($result['max_price'] ?? 0);

        if ($minPrice > 0 && $maxPrice > 0){
            $text .= ' priced ' . format_money($minPrice) . ' to ' . format_money($maxPrice);
        } elseif ($minPrice > 0){
            $text .= ' from ' . format_money($minPrice) . ' up';
        } elseif ($maxPrice > 0){
            $text .= ' under ' . format_money($maxPrice);
        }

        return $text;
    }

