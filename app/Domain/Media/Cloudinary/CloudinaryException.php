<?php

namespace App\Domain\Media\Cloudinary;

use RuntimeException;

/** Raised when Cloudinary refuses an upload/destroy call. */
class CloudinaryException extends RuntimeException {}
