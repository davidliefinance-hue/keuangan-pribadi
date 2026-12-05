<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\EstimateMortgage;
use Laravel\Mcp\Server;

final class PersonalFinanceServer extends Server
{
    protected string $name = 'Keuangan Pribadi';

    protected string $version = '1.0.0';

    protected string $instructions = 'Kalkulator memakai angka yang diberikan dalam percakapan. Nilai uang memakai Rupiah.';

    protected array $tools = [EstimateMortgage::class];
}
