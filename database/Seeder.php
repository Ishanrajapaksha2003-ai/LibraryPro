<?php
/** Demo data and first-admin creation. Used by install.php, database/seed.php and the tests. */
class Seeder
{
    public static function isEmpty(): bool
    {
        return (int) Database::scalar('SELECT COUNT(*) FROM users') === 0;
    }

    /** Only the administrator account - for a real, empty installation. */
    public static function adminOnly(string $name, string $email, string $password): array
    {
        return User::create($name, $email, $password, 'admin');
    }

    /** Full demo data set (dates are relative to today, so charts and overdue lists always have content). */
    public static function demo(): void
    {
        $db = Database::get();
        mt_srand(2026);
        $db->beginTransaction();

        $categories = [
            ['Fiction', 'Novels and short stories'], ['Science', 'Natural and applied sciences'],
            ['Technology', 'Computing and engineering'], ['History', 'History and biography'],
            ['Business', 'Management, economics and finance'], ['Sinhala Literature', 'Classic and modern Sinhala works'],
        ];
        // isbn, title, author, publisher, year, category, copies, description
        $books = [
            ['9780141439518', 'Pride and Prejudice', 'Jane Austen', 'Penguin Classics', 1813, 'Fiction', 3, 'A witty novel of manners, marriage and misjudgement in Regency England.'],
            ['9780061120084', 'To Kill a Mockingbird', 'Harper Lee', 'Harper Perennial', 1960, 'Fiction', 2, 'A young girl watches her father defend a Black man falsely accused in the American South.'],
            ['9780743273565', 'The Great Gatsby', 'F. Scott Fitzgerald', 'Scribner', 1925, 'Fiction', 2, 'Jazz Age tragedy of wealth, longing and the American dream.'],
            ['9780451524935', '1984', 'George Orwell', 'Signet Classics', 1949, 'Fiction', 3, 'A dystopian vision of total surveillance and manufactured truth.'],
            ['9780316769488', 'The Catcher in the Rye', 'J. D. Salinger', 'Little, Brown', 1951, 'Fiction', 1, 'Holden Caulfield wanders New York after leaving prep school.'],
            ['9780553380163', 'A Brief History of Time', 'Stephen Hawking', 'Bantam', 1988, 'Science', 2, 'From the Big Bang to black holes, explained for the general reader.'],
            ['9780199291151', 'The Selfish Gene', 'Richard Dawkins', 'Oxford University Press', 1976, 'Science', 2, 'Gene-centred view of evolution.'],
            ['9780393355628', 'Cosmos', 'Carl Sagan', 'Ballantine Books', 1980, 'Science', 1, 'A personal voyage through the universe and our place in it.'],
            ['9780345539434', 'The Origin of Species', 'Charles Darwin', 'Signet', 1859, 'Science', 2, 'The foundational work on natural selection.'],
            ['9780132350884', 'Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, 'Technology', 3, 'A handbook of agile software craftsmanship.'],
            ['9780201633610', 'Design Patterns', 'Erich Gamma et al.', 'Addison-Wesley', 1994, 'Technology', 2, 'Catalogue of reusable object-oriented design patterns.'],
            ['9780262033848', 'Introduction to Algorithms', 'Thomas H. Cormen', 'MIT Press', 2009, 'Technology', 2, 'Comprehensive textbook on algorithms.'],
            ['9781492078005', 'Fundamentals of Software Architecture', 'Mark Richards', "O'Reilly Media", 2020, 'Technology', 2, 'Engineering approach to architectural styles and trade-offs.'],
            ['9780134494166', 'Clean Architecture', 'Robert C. Martin', 'Pearson', 2017, 'Technology', 1, 'Principles of structuring software around business rules.'],
            ['9780062316097', 'Sapiens', 'Yuval Noah Harari', 'Harper', 2015, 'History', 3, 'A brief history of humankind.'],
            ['9780140449136', 'The Histories', 'Herodotus', 'Penguin Classics', 1430, 'History', 1, 'Early account of the Greco-Persian wars.'],
            ['9780679783275', 'Long Walk to Freedom', 'Nelson Mandela', 'Little, Brown', 1994, 'History', 2, 'Autobiography of Nelson Mandela.'],
            ['9780743269513', 'Team of Rivals', 'Doris Kearns Goodwin', 'Simon & Schuster', 2005, 'History', 1, 'Lincoln and his cabinet.'],
            ['9781591846444', 'The Lean Startup', 'Eric Ries', 'Crown Business', 2011, 'Business', 2, 'Building companies through validated learning.'],
            ['9780066620992', 'Good to Great', 'Jim Collins', 'HarperBusiness', 2001, 'Business', 2, 'Why some companies make the leap and others do not.'],
            ['9780743269087', 'The 7 Habits of Highly Effective People', 'Stephen R. Covey', 'Free Press', 1989, 'Business', 2, 'Principles of personal and professional effectiveness.'],
            ['9789552000014', 'Gamperaliya', 'Martin Wickramasinghe', 'Sarasavi', 1944, 'Sinhala Literature', 2, 'Classic Sinhala novel of changing village society.'],
            ['9789552000021', 'Madol Duwa', 'Martin Wickramasinghe', 'Sarasavi', 1947, 'Sinhala Literature', 2, 'Childhood adventures on a small island on the southern coast.'],
            ['9789552000038', 'Hunu Wattama', 'Mahagama Sekara', 'Godage', 1958, 'Sinhala Literature', 1, 'Collection of beloved Sinhala poems and songs.'],
            ['9789552000045', 'Viragaya', 'Martin Wickramasinghe', 'Sarasavi', 1956, 'Sinhala Literature', 1, 'Introspective novel about detachment and desire.'],
        ];
        $members = [
            ['Nimal Perera', 'nimal@example.com', '0771234567'], ['Kamala Silva', 'kamala@example.com', '0712345678'],
            ['Saman Fernando', 'saman@example.com', '0753456789'], ['Dilini Jayawardena', 'dilini@example.com', '0764567890'],
            ['Ruwan Bandara', 'ruwan@example.com', '0775678901'], ['Tharushi Wijesinghe', 'tharushi@example.com', '0786789012'],
            ['Chamara Gunasekara', 'chamara@example.com', '0707890123'], ['Nadeesha Kumari', 'nadeesha@example.com', '0728901234'],
        ];

        $daysAgo = fn(int $n): string => date('Y-m-d', strtotime("-$n days"));
        $addLoan = function (int $user, int $book, string $borrowed, ?string $returned = null, bool $finePaid = false) {
            $due = date('Y-m-d', strtotime($borrowed . ' +' . config('loan_days') . ' days'));
            $fine = $returned ? max(0, days_between($due, $returned)) * config('fine_per_day') : 0;
            $paid = ($fine > 0 && $finePaid);
            $loanId = Database::insert('INSERT INTO loans (user_id, book_id, borrowed_at, due_date, returned_at, fine_amount, fine_paid) VALUES (?,?,?,?,?,?,?)',
                [$user, $book, $borrowed, $due, $returned, $fine, $paid ? 1 : 0]);
            if ($paid) {
                Database::run('INSERT INTO payments (loan_id, user_id, amount, method, reference, received_by, paid_at) VALUES (?,?,?,?,?,?,?)',
                    [$loanId, $user, $fine, mt_rand(0, 1) ? 'cash' : 'online-demo', 'PAY-' . date('ymd', strtotime($returned)) . '-' . strtoupper(dechex(mt_rand(0x100000, 0xFFFFFF))), null, $returned . ' 11:00:00']);
            }
        };

        User::create('Library Administrator', 'admin@library.lk', 'Admin@123', 'admin', '0112345678');
        User::create('Kamala Perera', 'librarian@library.lk', 'Librarian@123', 'librarian', '0112345679');
        $memberIds = [];
        foreach ($members as [$name, $email, $phone]) {
            [$id] = User::create($name, $email, 'Member@123', 'member', $phone);
            $memberIds[] = $id;
        }
        $catIds = [];
        foreach ($categories as [$name, $desc]) {
            $catIds[$name] = Database::insert('INSERT INTO categories (name, description) VALUES (?,?)', [$name, $desc]);
        }
        $bookIds = [];
        foreach ($books as [$isbn, $title, $author, $pub, $year, $cat, $copies, $desc]) {
            $bookIds[$title] = Database::insert(
                'INSERT INTO books (isbn,title,author,publisher,year,category_id,total_copies,available_copies,description) VALUES (?,?,?,?,?,?,?,?,?)',
                [$isbn, $title, $author, $pub, $year, $catIds[$cat], $copies, $copies, $desc]);
            // demo covers ship with the project (typographic placeholders, not publisher artwork)
            if (is_file(BASE_PATH . '/public/uploads/covers/sample-' . $isbn . '.jpg')) {
                Database::run('UPDATE books SET cover_image = ? WHERE id = ?', ['sample-' . $isbn . '.jpg', $bookIds[$title]]);
            }
        }
        [$nimal, $kamala, $saman, $dilini, $ruwan, $tharushi, $chamara, $nadeesha] = $memberIds;
        $allBooks = array_values($bookIds);

        // ~6 months of returned loans for the charts
        for ($i = 0; $i < 46; $i++) {
            $ago = mt_rand(16, 175);
            $late = mt_rand(0, 99) < 22;
            $kept = $late ? mt_rand(15, 26) : mt_rand(4, 13);
            $borrowed = $daysAgo($ago);
            $returned = min(date('Y-m-d', strtotime("$borrowed +$kept days")), $daysAgo(1));
            $addLoan($memberIds[mt_rand(1, count($memberIds) - 1)], $allBooks[mt_rand(0, count($allBooks) - 1)], $borrowed, $returned, mt_rand(0, 99) < 75);
        }
        // two members with unpaid fines
        $addLoan($ruwan, $bookIds['Clean Code'], $daysAgo(60), $daysAgo(36));
        $addLoan($chamara, $bookIds['Sapiens'], $daysAgo(45), $daysAgo(24));
        Notification::push($ruwan, 'fine', 'Fine issued', "A fine applies to 'Clean Code'. You can pay it online.", url('payments/index'));
        Notification::push($chamara, 'fine', 'Fine issued', "A fine applies to 'Sapiens'. You can pay it online.", url('payments/index'));
        // current loans
        $addLoan($nimal, $bookIds['Clean Architecture'], $daysAgo(3));
        $addLoan($kamala, $bookIds['The Catcher in the Rye'], $daysAgo(5));
        $addLoan($kamala, $bookIds['Design Patterns'], $daysAgo(9));
        $addLoan($saman, $bookIds['Cosmos'], $daysAgo(2));
        $addLoan($dilini, $bookIds['Gamperaliya'], $daysAgo(12));
        $addLoan($tharushi, $bookIds['Hunu Wattama'], $daysAgo(7));
        // overdue
        $addLoan($saman, $bookIds['The Histories'], $daysAgo(29));
        $addLoan($nadeesha, $bookIds['Introduction to Algorithms'], $daysAgo(24));
        $addLoan($dilini, $bookIds['Viragaya'], $daysAgo(21));
        $addLoan($tharushi, $bookIds['Team of Rivals'], $daysAgo(17));

        // keep stock consistent with open loans
        Database::run('UPDATE books SET available_copies = total_copies - (SELECT COUNT(*) FROM loans l WHERE l.book_id = books.id AND l.returned_at IS NULL)');
        // reservations on single-copy books that are out
        Database::run("INSERT INTO reservations (user_id, book_id, status, created_at) VALUES (?,?,'waiting',?)", [$nimal, $bookIds['Hunu Wattama'], date('Y-m-d H:i:s')]);
        Database::run("INSERT INTO reservations (user_id, book_id, status, created_at) VALUES (?,?,'waiting',?)", [$ruwan, $bookIds['The Catcher in the Rye'], date('Y-m-d H:i:s')]);
        $db->commit();
        // let the reminder job run once so the bell and the e-mail outbox have content
        Reminder::run();
    }
}
