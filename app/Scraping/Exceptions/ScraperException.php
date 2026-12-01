<?php

namespace App\Scraping\Exceptions;

use RuntimeException;

/**
 * Bir adapter veriyi çekemediğinde fırlatılır (site değişti, bot koruması,
 * zaman aşımı vb.). Importer bunu yakalar, loglar ve diğer operatörlere devam eder —
 * tek operatörün düşmesi tüm güncellemeyi çökertmez.
 */
class ScraperException extends RuntimeException
{
}
