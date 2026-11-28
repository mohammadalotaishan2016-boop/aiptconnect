<?php

namespace App\Http\Middleware;

/**
 * The named file fields only take images.
 * Usage: ->middleware('image.uploads:logo')  ->middleware('image.uploads:trademark_logo,new_client_logo')
 */
class ImageUploads extends UploadTypeGuard
{
    protected const TYPES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    protected const LABEL = 'an image';
}
