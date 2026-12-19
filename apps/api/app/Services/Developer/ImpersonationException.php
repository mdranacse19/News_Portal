<?php

namespace App\Services\Developer;

use RuntimeException;

/**
 * A switch-account request that was refused (reason is safe to show the developer).
 */
class ImpersonationException extends RuntimeException {}
