<?php

namespace Webkul\Chatter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Webkul\Security\Models\User;
use Webkul\Support\Models\Company;
use Webkul\Support\Traits\BelongsToCompany;

class Attachment extends Model
{
    use BelongsToCompany;

    /**
     * The disks an attachment file can be on: the public disk, and the private `local` disk.
     *
     * @var array<int, string>
     */
    public const FILE_DISKS = ['public', 'local'];

    protected $table = 'chatter_attachments';

    protected $fillable = [
        'company_id',
        'creator_id',
        'message_id',
        'file_size',
        'name',
        'messageable',
        'file_path',
        'original_file_name',
        'mime_type',
    ];

    protected $appends = ['url'];

    public function messageable()
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function getUrlAttribute(): string
    {
        return Storage::url($this->file_path);
    }

    public function message()
    {
        return $this->belongsTo(Message::class, 'message_id');
    }

    public static function boot()
    {
        parent::boot();

        static::creating(function ($attachment) {
            $attachment->creator_id ??= Auth::id();
        });

        static::deleted(function (Attachment $attachment): void {
            $attachment->deleteStoredFile();
        });
    }

    /**
     * The disks that hold the file. A file uploaded in the chatter is on the public disk; the
     * documents the modules keep for a record (sent quotations and purchase orders, invoice
     * PDFs) are on the private `local` disk under the same kind of relative path. A path that
     * leaves the disk's folder is on no disk.
     *
     * @return array<int, string>
     */
    public function storageDisks(): array
    {
        if (blank($this->file_path)) {
            return [];
        }

        return array_values(array_filter(
            self::FILE_DISKS,
            function (string $disk): bool {
                try {
                    return Storage::disk($disk)->exists($this->file_path);
                } catch (PathTraversalDetected) {
                    return false;
                }
            },
        ));
    }

    /**
     * Delete the file from every disk it is on, unless another attachment still points at it.
     * A module document sits alone in a folder named by a random UUID (pdfs/{uuid}/invoice.pdf),
     * so that folder is deleted too once it is empty; a top-level folder such as pdfs or
     * chats-attachments is kept.
     */
    public function deleteStoredFile(): void
    {
        $disks = $this->storageDisks();

        if ($disks === []) {
            return;
        }

        $isShared = static::query()
            ->withoutGlobalScopes()
            ->where('file_path', $this->file_path)
            ->whereKeyNot($this->getKey())
            ->exists();

        if ($isShared) {
            return;
        }

        foreach ($disks as $disk) {
            Storage::disk($disk)->delete($this->file_path);

            $this->deleteEmptyFolder($disk);
        }
    }

    /**
     * Delete the folder that held the file when it is a folder of its own, below a top-level
     * folder, and nothing is left in it.
     */
    protected function deleteEmptyFolder(string $disk): void
    {
        $folder = dirname($this->file_path);

        if ($folder === '.' || ! str_contains($folder, '/')) {
            return;
        }

        $storage = Storage::disk($disk);

        if ($storage->files($folder) === [] && $storage->directories($folder) === []) {
            $storage->deleteDirectory($folder);
        }
    }
}
