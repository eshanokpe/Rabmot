<?php

namespace App\Services\Payments;

use RuntimeException;

/** The payment gateway could not be reached, refused the request, or answered with something unusable. */
class PaymentGatewayException extends RuntimeException {}
