<?php

namespace App\Kernel;

use RuntimeException;

/**
 * Penolakan aturan bisnis yang pesannya aman ditampilkan ke user, misalnya stok tidak cukup.
 */
class RuleViolation extends RuntimeException {}
