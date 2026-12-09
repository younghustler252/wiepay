<?php

function BannerSlide_statuses()
{
        return [
            'visible' => 'Visible',
            'hidden' => 'Hidden',
        ];
    }

function BannerSlide_all()
{
        return db_fetch_all("SELECT * FROM banner_slides ORDER BY position ASC, id ASC");
    }

// What the home page shows. A slide with no stored image would render an// empty box, so it never reaches the storefront.
function BannerSlide_visible()
{
        return db_fetch_all(
            "SELECT * FROM banner_slides WHERE status = ? AND image_path <> ''"
            . " ORDER BY position ASC, id ASC",
            ['visible']
        );
    }

function BannerSlide_findById(int $id)
{
        return db_fetch("SELECT * FROM banner_slides WHERE id = ?", [$id]);
    }

function BannerSlide_expect(int $id)
{
        $slide = BannerSlide_findById($id);
        if ($slide === null){
            throw new Exception("That slide is not on record");
        }

        return $slide;
    }

function BannerSlide_counts()
{
        return [
            'visible' => db_count("SELECT * FROM banner_slides WHERE status = ?", ['visible']),
            'hidden' => db_count("SELECT * FROM banner_slides WHERE status = ?", ['hidden']),
        ];
    }

function BannerSlide_allowedMimes()
{
        $config = load_config('uploads');
        return $config['image_mimes'] ?? ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    }

function BannerSlide_clean(array $details)
{
        $title = new SlideTitle((string) ($details['title'] ?? ''));
        $subtitle = trim($details['subtitle'] ?? '');
        $linkUrl = new SlideLinkUrl((string) ($details['link_url'] ?? ''));
        $linkLabel = trim($details['link_label'] ?? '');
        $status = (string) ($details['status'] ?? 'visible');

        if (!isset(BannerSlide_statuses()[$status])){
            throw new Exception("{$status} is not a slide status");
        }

        if ($linkUrl->value() !== '' && $linkLabel === ''){
            $linkLabel = 'Shop now';
        }

        return [
            'title' => $title->value(),
            'subtitle' => substr($subtitle, 0, 255),
            'link_url' => $linkUrl->value(),
            'link_label' => substr($linkLabel, 0, 120),
            'status' => $status,
        ];
    }

function BannerSlide_create(array $details, array $file, int $adminId = 0)
{
        $clean = BannerSlide_clean($details);

        $stored = Upload_store($file, 'banners', BannerSlide_allowedMimes(), true);

        try {
            db_query(
                "INSERT INTO banner_slides (title, subtitle, image_path, image_mime, link_url, link_label, position, status, created_at)"
                . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $clean['title'],
                    $clean['subtitle'],
                    $stored['path'],
                    $stored['mime_type'],
                    $clean['link_url'],
                    $clean['link_label'],
                    BannerSlide_nextPosition(),
                    $clean['status'],
                    date('Y-m-d H:i:s'),
                ]
            );
        } catch (Exception $e) {
            Upload_delete($stored['path']);
            throw $e;
        }

        $id = (int) db_insert_id();

        Moderation_log($adminId, 'banner_slide', $id, 'created', $clean['title']);

        return $id;
    }

// The image is optional here: leaving the field empty keeps the stored one.
function BannerSlide_update(int $id, array $details, array $file = [], int $adminId = 0)
{
        $slide = BannerSlide_expect($id);
        $clean = BannerSlide_clean($details);

        $path = $slide['image_path'];
        $mime = $slide['image_mime'];
        $replaced = false;

        if (isset($file['error']) && (int) $file['error'] !== UPLOAD_ERR_NO_FILE){
            $stored = Upload_store($file, 'banners', BannerSlide_allowedMimes(), true);
            $path = $stored['path'];
            $mime = $stored['mime_type'];
            $replaced = true;
        }

        try {
            db_query(
                "UPDATE banner_slides SET title = ?, subtitle = ?, image_path = ?, image_mime = ?,"
                . " link_url = ?, link_label = ?, status = ? WHERE id = ?",
                [
                    $clean['title'],
                    $clean['subtitle'],
                    $path,
                    $mime,
                    $clean['link_url'],
                    $clean['link_label'],
                    $clean['status'],
                    $id,
                ]
            );
        } catch (Exception $e) {
            if ($replaced){
                Upload_delete($path);
            }
            throw $e;
        }

        if ($replaced && $slide['image_path'] !== ''){
            Upload_delete($slide['image_path']);
        }

        Moderation_log($adminId, 'banner_slide', $id, 'updated', $clean['title']);

        return BannerSlide_findById($id);
    }

function BannerSlide_nextPosition()
{
        $row = db_fetch("SELECT MAX(position) AS top FROM banner_slides");
        return $row === null ? 0 : ((int) ($row['top'] ?? 0)) + 1;
    }

// Positions are rewritten from the top every time, so they stay dense however// many slides have come and gone.
function BannerSlide_move(int $id, string $direction)
{
        BannerSlide_expect($id);

        $order = [];
        foreach (BannerSlide_all() as $slide){
            $order[] = (int) $slide['id'];
        }

        $at = array_search($id, $order, true);
        if ($at === false){
            return false;
        }

        $to = $direction == 'up' ? $at - 1 : $at + 1;

        if ($to < 0 || $to >= count($order)){
            return false;
        }

        $swap = $order[$to];
        $order[$to] = $order[$at];
        $order[$at] = $swap;

        $opened = db_begin_transaction();
        try {
            foreach ($order as $position => $slideId){
                db_query("UPDATE banner_slides SET position = ? WHERE id = ?", [$position, $slideId]);
            }

            if ($opened){
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened){
                db_rollback();
            }
            throw $e;
        }

        return true;
    }

function BannerSlide_setStatus(int $id, string $status, int $adminId = 0)
{
        BannerSlide_expect($id);

        if (!isset(BannerSlide_statuses()[$status])){
            throw new Exception("{$status} is not a slide status");
        }

        db_query("UPDATE banner_slides SET status = ? WHERE id = ?", [$status, $id]);

        Moderation_log($adminId, 'banner_slide', $id, $status, '');

        return BannerSlide_findById($id);
    }

function BannerSlide_delete(int $id, int $adminId = 0)
{
        $slide = BannerSlide_expect($id);

        db_query("DELETE FROM banner_slides WHERE id = ?", [$id]);

        if ($slide['image_path'] !== ''){
            Upload_delete($slide['image_path']);
        }

        Moderation_log($adminId, 'banner_slide', $id, 'deleted', $slide['title']);

        return true;
    }

