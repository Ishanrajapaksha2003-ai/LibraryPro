<?php
/** FR11 - Dashboard with statistics and charts (admin overview / member overview). */
class DashboardController extends Controller
{
    /** Same order as --ch1..--ch8 in style.css */
    private const PALETTE = ['#274b8f', '#c0742b', '#2e7d6b', '#8a3b4a', '#6f7fb4', '#7a8f3a', '#b08a2e', '#5a5f66'];

    public function index(): void
    {
        $this->requireLogin();
        if (is_staff()) {
            $data = Cache::remember('dashboard.staff.' . today(), function () {
                $stats = Loan::stats() + [
                    'books'        => Book::count(),
                    'copies'       => Book::totalCopies(),
                    'members'      => User::count('member'),
                    'reservations' => Reservation::countOpen(),
                ];
                $monthly = Loan::monthlyCounts(6);
                $top = max(array_merge(array_column($monthly, 'count'), [1]));

                // CSS conic-gradient for the category donut (built here, no JS library needed)
                $distribution = Category::distribution();
                $total = array_sum(array_column($distribution, 'total')) ?: 1;
                $stops = [];
                $legend = [];
                $start = 0.0;
                foreach ($distribution as $i => $d) {
                    $colour = self::PALETTE[$i % count(self::PALETTE)];
                    $end = $start + $d['total'] * 100 / $total;
                    $stops[] = sprintf('%s %.2f%% %.2f%%', $colour, $start, $end);
                    $legend[] = ['name' => $d['name'], 'total' => $d['total'], 'colour' => $colour];
                    $start = $end;
                }
                return compact('stats', 'monthly', 'top', 'distribution', 'stops', 'legend');
            });
            extract($data);
            $this->render('dashboard_admin', [
                'stats'    => $stats,
                'monthly'  => $monthly,
                'top'      => $top,
                'gradient' => $stops ? implode(', ', $stops) : '#ddd 0% 100%',
                'legend'   => $legend,
                'popular'  => Book::mostBorrowed(5),
                'dueSoon'  => Loan::dueSoon(7, null, 3),
                'overdue'  => Loan::overdue(),
                'dueToday' => Loan::dueOn(),
                'ready'    => Reservation::readyList(),
            ]);
            return;
        }
        $uid = (int) current_user()['id'];
        $this->render('dashboard_member', [
            'loans'        => Loan::activeForUser($uid),
            'reservations' => Reservation::forUser($uid),
            'fines'        => Loan::unpaidFines($uid),
            'dueSoon'      => Loan::dueSoon(7, $uid, 3),
            'popular'      => Book::mostBorrowed(5),
        ]);
    }
}
