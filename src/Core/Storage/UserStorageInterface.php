<?php

namespace App\Core\Storage;

interface UserStorageInterface
{
    public function getUserUploadsDir(): string;
    public function getUserInternalFilesDir(): string;
}