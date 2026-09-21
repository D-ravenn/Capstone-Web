<?php

namespace App\Support;

final class FarmHealthTerms
{
  /**
   * Owner-provided farm terminology. Not mapped to AI screening classes.
   *
   * @return list<string>
   */
  public static function defaults(): array
  {
    return ['Piang', 'Sipon', 'Sneezing'];
  }
}
