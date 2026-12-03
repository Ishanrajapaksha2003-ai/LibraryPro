<?php
/** Analytics dashboard: charts are drawn in the browser (public/js/charts.js) from /api/analytics. */
class AnalyticsController extends Controller
{
    public function index(): void
    {
        $this->requireStaff();
        $this->render('analytics/index', ['data' => Analytics::all()]);
    }
}
