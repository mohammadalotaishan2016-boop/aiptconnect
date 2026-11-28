<?php

namespace App\Http\Middleware;

/**
 * The named file fields only take documents (PDF, Word, Excel, CSV).
 * Usage: ->middleware('document.uploads:attachment')
 */
class DocumentUploads extends UploadTypeGuard
{
    protected const TYPES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv'];

    protected const LABEL = 'a document';
}
