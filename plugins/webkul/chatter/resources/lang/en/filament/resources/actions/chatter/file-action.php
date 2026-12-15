<?php

return [
    'setup' => [
        'title'   => 'Attachments',
        'tooltip' => 'Upload Attachments',

        'modal-submit-action-label' => 'Upload',

        'form' => [
            'fields' => [
                'files'                  => 'Files',
                'attachment-helper-text' => 'Max file size: 10MB. Allowed types: Images, PDF, Word, Excel, Text',

                'documents' => [
                    'label'       => 'Sent documents',
                    'helper-text' => 'Kept with the message they were sent with. They open only for people who may view this record and cannot be removed here.',
                    'missing'     => ':name (file not found)',
                ],

                'actions' => [
                    'delete' => [
                        'title' => 'File deleted',
                        'body'  => 'File has been deleted successfully.',
                    ],
                ],
            ],
        ],

        'actions' => [
            'notification' => [
                'success' => [
                    'title' => 'Attachments Uploaded',
                    'body'  => 'Attachments uploaded successfully.',
                ],

                'warning'  => [
                    'title' => 'No new files',
                    'body'  => 'All files have already been uploaded.',
                ],

                'error' => [
                    'title' => 'Attachment upload error',
                    'body'  => 'Failed to upload attachments ',
                ],
            ],
        ],
    ],
];
