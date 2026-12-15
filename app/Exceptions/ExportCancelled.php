<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown inside a running export when an admin has pressed Stop.
 */
class ExportCancelled extends RuntimeException {}
