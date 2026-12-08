<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\PostTarget;
use App\Support\Time;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __invoke(Request $request): View
    {
        $mode = in_array($request->query('view'), ['month', 'week', 'day', 'list'], true) ? $request->query('view') : 'month';
        $date = (string) $request->query('date');
        $focus = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            ? CarbonImmutable::parse($date, Time::zone())
            : CarbonImmutable::now(Time::zone())->startOfDay();

        [$from, $to] = match ($mode) {
            'month' => [$focus->startOfMonth()->startOfWeek(), $focus->endOfMonth()->endOfWeek()],
            'week' => [$focus->startOfWeek(), $focus->endOfWeek()],
            'day' => [$focus->startOfDay(), $focus->endOfDay()],
            'list' => [$focus->startOfDay(), $focus->addDays(60)->endOfDay()],
        };

        $targets = PostTarget::with(['post.brand', 'account'])
            ->whereNotNull('scheduled_at')
            ->whereBetween('scheduled_at', [$from->utc(), $to->utc()])
            ->when($request->integer('brand'), fn ($q, $id) => $q->whereHas('post', fn ($p) => $p->where('brand_id', $id)))
            ->orderBy('scheduled_at')
            ->get()
            ->groupBy(fn (PostTarget $t) => Time::show($t->scheduled_at, 'Y-m-d'));

        $days = [];
        for ($day = $from->startOfDay(); $day <= $to; $day = $day->addDay()) {
            $days[] = $day;
        }

        $step = ['month' => 'month', 'week' => 'week', 'day' => 'day', 'list' => 'month'][$mode];

        return view('calendar', [
            'mode' => $mode,
            'focus' => $focus,
            'days' => $days,
            'targets' => $targets,
            'previous' => $focus->sub($step, 1)->toDateString(),
            'next' => $focus->add($step, 1)->toDateString(),
            'brands' => Brand::orderBy('id')->get(),
            'brandId' => $request->integer('brand'),
        ]);
    }
}
