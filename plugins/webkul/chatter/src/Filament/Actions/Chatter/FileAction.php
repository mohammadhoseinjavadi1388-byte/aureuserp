<?php

namespace Webkul\Chatter\Filament\Actions\Chatter;

use Exception;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\TextSize;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Webkul\Chatter\Models\Attachment;

/**
 * The chatter's attachments dialog.
 *
 * The uploader manages the files people attach in the chatter, which live on the public disk.
 * The documents a module keeps for the record (a sent quotation, a purchase order, an invoice
 * PDF) live on the private disk: they are listed below the uploader, read-only, with a link
 * through the module's authorised /storage route, and they are removed with their message.
 */
class FileAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'file.action';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('chatter::filament/resources/actions/chatter/file-action.setup.title'))
            ->color('gray')
            ->outlined()
            ->tooltip(__('chatter::filament/resources/actions/chatter/file-action.setup.tooltip'))
            ->badge(fn ($record) => $record->attachments()->count())
            ->schema([
                FileUpload::make('files')
                    ->label(__('chatter::filament/resources/actions/chatter/file-action.setup.form.fields.files'))
                    ->hiddenLabel()
                    ->multiple()
                    ->directory('chats-attachments')
                    ->disk('public')
                    ->visibility('public')
                    ->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file): string {
                        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));

                        return Str::random(16).'-'.($name ?: 'file').'.'.($file->guessExtension() ?: 'bin');
                    })
                    ->downloadable()
                    ->openable()
                    ->reorderable()
                    ->previewable(true)
                    ->deletable()
                    ->imagePreviewHeight('100')
                    ->deleteUploadedFileUsing(function ($file, ?Model $record) {
                        if (! $record) {
                            return;
                        }

                        if (method_exists($record, 'removeAttachment')) {
                            $attachment = $record->attachments()->where('file_path', $file)->first();

                            if ($attachment) {
                                $record->removeAttachment($attachment->id);
                            } else {
                                Storage::disk('public')->delete($file);
                            }
                        } else {
                            $attachment = $record->attachments()->where('file_path', $file)->first();

                            if ($attachment) {
                                $attachment->delete();
                            }

                            Storage::disk('public')->delete($file);
                        }

                        Notification::make()
                            ->success()
                            ->title(__('chatter::filament/resources/actions/chatter/file-action.setup.form.fields.actions.delete.title'))
                            ->body(__('chatter::filament/resources/actions/chatter/file-action.setup.form.fields.actions.delete.body'))
                            ->send();
                    })
                    ->acceptedFileTypes([
                        'image/jpeg',
                        'image/png',
                        'image/gif',
                        'image/bmp',
                        'image/webp',
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'text/plain',
                    ])
                    ->maxSize(10240)
                    ->helperText(__('chatter::filament/resources/actions/chatter/file-action.setup.form.fields.attachment-helper-text'))
                    ->columnSpanFull()
                    ->required()
                    ->preventFilePathTampering(
                        allowFilePathUsing: fn (string $file, ?Model $record): bool => in_array($file, static::publicFilePaths($record), true),
                    )
                    ->default(fn (?Model $record): array => static::publicFilePaths($record)),
                Actions::make(fn (?Model $record): array => static::documentLinks($record))
                    ->label(__('chatter::filament/resources/actions/chatter/file-action.setup.form.fields.documents.label'))
                    ->belowContent(
                        Text::make(__('chatter::filament/resources/actions/chatter/file-action.setup.form.fields.documents.helper-text'))
                            ->size(TextSize::ExtraSmall),
                    ),
            ])
            ->action(function (FileAction $action, array $data, ?Model $record): void {
                try {
                    $existingFiles = $record->attachments()
                        ->latest()
                        ->get()
                        ->pluck('file_path')
                        ->toArray();

                    $newFiles = array_filter($data['files'] ?? [], function ($file) use ($existingFiles) {
                        return ! in_array($file, $existingFiles);
                    });

                    if (! empty($newFiles)) {
                        $record->addAttachments($newFiles);

                        Notification::make()
                            ->success()
                            ->title(__('chatter::filament/resources/actions/chatter/file-action.setup.actions.notification.success.title'))
                            ->body(__('chatter::filament/resources/actions/chatter/file-action.setup.actions.notification.success.body'))
                            ->send();
                    } else {
                        Notification::make()
                            ->info()
                            ->title(__('chatter::filament/resources/actions/chatter/file-action.setup.actions.notification.warning.title'))
                            ->body(__('chatter::filament/resources/actions/chatter/file-action.setup.actions.notification.warning.body'))
                            ->send();
                    }
                } catch (Exception $e) {
                    Notification::make()
                        ->danger()
                        ->title(__('chatter::filament/resources/actions/chatter/file-action.setup.actions.notification.error.title'))
                        ->body(__('chatter::filament/resources/actions/chatter/file-action.setup.actions.notification.error.body'))
                        ->send();

                    report($e);
                }

                $action->resetFormData();
            })
            ->modalHeading(__('chatter::filament/resources/actions/chatter/file-action.setup.title'))
            ->icon('heroicon-o-paper-clip')
            ->modalIcon('heroicon-o-paper-clip')
            ->iconPosition(IconPosition::Before)
            ->after(function ($livewire) {
                if (method_exists($livewire, 'dispatch')) {
                    $livewire->dispatch('chatter.refresh');
                }
            })
            ->extraModalWindowAttributes(['class' => 'fi-chatter-modal'])
            ->modalSubmitAction(
                fn ($action) => $action
                    ->label(__('chatter::filament/resources/actions/chatter/file-action.setup.modal-submit-action-label'))
                    ->icon('heroicon-m-paper-airplane')
            )
            ->modalWidth(Width::ExtraLarge)
            ->slideOver(false);
    }

    /**
     * The record's attachments, newest first.
     *
     * @return Collection<int, Attachment>
     */
    protected static function attachmentsOf(?Model $record): Collection
    {
        if (! $record || ! method_exists($record, 'attachments')) {
            return collect();
        }

        return $record->attachments()->latest()->get();
    }

    /**
     * The paths of the attachments whose file is on the public disk: the files the uploader
     * shows and may remove.
     *
     * @return array<int, string>
     */
    protected static function publicFilePaths(?Model $record): array
    {
        return static::attachmentsOf($record)
            ->filter(fn (Attachment $attachment): bool => in_array('public', $attachment->storageDisks(), true))
            ->pluck('file_path')
            ->values()
            ->all();
    }

    /**
     * A read-only link for every other attachment: a module document on the private disk opens
     * through its module's authorised /storage route, never from the public disk. A file that is
     * on no disk is shown as missing, so the list matches the count on the button.
     *
     * @return array<int, Action>
     */
    protected static function documentLinks(?Model $record): array
    {
        return static::attachmentsOf($record)
            ->reject(fn (Attachment $attachment): bool => in_array('public', $attachment->storageDisks(), true))
            ->map(function (Attachment $attachment): Action {
                $name = $attachment->original_file_name ?: basename((string) $attachment->file_path);

                $isAvailable = $attachment->storageDisks() !== [];

                return Action::make('document_'.$attachment->getKey())
                    ->label($isAvailable
                        ? $name
                        : __('chatter::filament/resources/actions/chatter/file-action.setup.form.fields.documents.missing', ['name' => $name]))
                    ->link()
                    ->color($isAvailable ? 'primary' : 'gray')
                    ->icon($isAvailable ? 'heroicon-m-arrow-top-right-on-square' : 'heroicon-m-exclamation-triangle')
                    ->iconPosition(IconPosition::After)
                    ->url($isAvailable ? Storage::url($attachment->file_path) : null, shouldOpenInNewTab: true)
                    ->disabled(! $isAvailable)
                    ->extraAttributes($isAvailable ? ['class' => 'bridge-latin'] : []);
            })
            ->values()
            ->all();
    }
}
