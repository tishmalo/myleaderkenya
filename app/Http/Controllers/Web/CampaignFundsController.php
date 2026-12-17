<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Web\CampaignFundsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CampaignFundsController extends Controller
{
    public function __construct(private CampaignFundsService $funds) {}

    /** Every aspirant's contributions and campaign spending, on one public page. */
    public function index(Request $request): View
    {
        return view('campaign-funds.index', $this->funds->pageData([
            'period' => $request->query('period'),
            'position' => ctype_digit((string) $request->query('position')) ? $request->query('position') : null,
            'county' => is_string($request->query('county')) ? mb_substr($request->query('county'), 0, 80) : null,
        ]));
    }
}
