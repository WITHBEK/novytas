<?php

namespace App\Exceptions;

use RuntimeException;

/** The SMS provider could not accept the message (network, credentials, credits, number). */
class SmsDeliveryException extends RuntimeException {}
