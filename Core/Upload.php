<?php

function Upload_config()
{
        return load_config('uploads');
    }

function Upload_maxSize()
{
        $config = Upload_config();
        return (int) ($config['max_size'] ?? 3145728);
    }

function Upload_root()
{
        $config = Upload_config();
        return rtrim($config['path'] ?? 'storage/uploads', '/');
    }

// The extension is derived from the sniffed type, never from the name the// browser sent, so a .php cannot ride in on an image upload.
function Upload_extensionFor(string $mimeType)
{
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];

        if (!isset($extensions[$mimeType])){
            throw new Exception("Files of type {$mimeType} are not accepted");
        }

        return $extensions[$mimeType];
    }

function Upload_describeError(int $error)
{
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'That file is larger than the server allows',
            UPLOAD_ERR_FORM_SIZE => 'That file is larger than the form allows',
            UPLOAD_ERR_PARTIAL => 'That file only uploaded part way, please try again',
            UPLOAD_ERR_NO_FILE => 'Choose a file to upload',
            UPLOAD_ERR_NO_TMP_DIR => 'The server has nowhere to put the upload',
            UPLOAD_ERR_CANT_WRITE => 'The server could not write the upload to disk',
            UPLOAD_ERR_EXTENSION => 'The server refused the upload',
        ];

        return $messages[$error] ?? 'That upload did not work';
    }

function Upload_inspect(array $file, array $allowedMimes, bool $mustBeImage)
{
        if (!isset($file['tmp_name'], $file['error'])){
            throw new Exception("Choose a file to upload");
        }

        if ((int) $file['error'] !== UPLOAD_ERR_OK){
            throw new Exception(Upload_describeError((int) $file['error']));
        }

        if (!is_uploaded_file($file['tmp_name'])){
            throw new Exception("That upload could not be verified");
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size < 1){
            throw new Exception("That file is empty");
        }

        if ($size > Upload_maxSize()){
            throw new Exception("Keep files under " . round(Upload_maxSize() / 1048576, 1) . "MB");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!is_string($mimeType) || !in_array($mimeType, $allowedMimes)){
            throw new Exception("That file type is not accepted here");
        }

        // An image must really decode as one, not just claim the type.
        if ($mustBeImage && getimagesize($file['tmp_name']) === false){
            throw new Exception("That image could not be read");
        }

        return [
            'mime_type' => $mimeType,
            'size' => $size,
            'original_name' => Upload_cleanName((string) ($file['name'] ?? 'upload')),
        ];
    }

function Upload_cleanName(string $name)
{
        $name = basename($name);
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);

        return substr($name, 0, 255);
    }

function Upload_store(array $file, string $folder, array $allowedMimes, bool $mustBeImage = true)
{
        $details = Upload_inspect($file, $allowedMimes, $mustBeImage);

        $folder = preg_replace('/[^a-z0-9-]/', '', strtolower($folder));
        $directory = Upload_root() . '/' . $folder . '/' . date('Y/m');

        if (!is_dir($directory) && !mkdir($directory, 0775, true)){
            throw new Exception("The upload folder could not be created");
        }

        $relative = $directory . '/' . bin2hex(random_bytes(16)) . '.' . Upload_extensionFor($details['mime_type']);

        if (!move_uploaded_file($file['tmp_name'], $relative)){
            throw new Exception("That upload could not be saved");
        }

        chmod($relative, 0644);

        $stored = ['path' => $relative, 'mime_type' => $details['mime_type'], 'size' => $details['size']];

        if ($mustBeImage){
            try {
                $stored = Image_optimize($relative, $details['mime_type'], $folder);
            } catch (Exception $e) {
                @unlink($relative);
                throw $e;
            }
        }

        return $stored + ['original_name' => $details['original_name']];
    }

function Upload_exists(string $path)
{
        return Upload_within($path) && is_file($path);
    }

// Paths come from our own rows, but reading is still pinned inside the upload// root so a tampered value cannot walk the filesystem.
function Upload_within(string $path)
{
        $root = realpath(Upload_root());
        $real = realpath($path);

        return $root !== false && $real !== false && strpos($real, $root . DIRECTORY_SEPARATOR) === 0;
    }

function Upload_stream(string $path, string $mimeType, string $originalName = '', bool $asDownload = false)
{
        if (!Upload_exists($path)){
            throw new Exception("404");
        }

        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=300');

        if ($asDownload && $originalName !== ''){
            header('Content-Disposition: attachment; filename="' . Upload_cleanName($originalName) . '"');
        }

        readfile($path);
    }

function Upload_delete(string $path)
{
        if (!Upload_exists($path)){
            return false;
        }

        return unlink($path);
    }

