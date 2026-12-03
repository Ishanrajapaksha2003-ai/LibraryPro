<?php
/** FR3 / FR5 - Book catalogue: search, view, add, edit, delete. */
class BooksController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();
        $q = $this->input('q');
        $categoryId = $this->intParam('category');
        $availability = $this->input('availability');
        $page = max(1, $this->intParam('page') ?? 1);
        $perPage = config('per_page');
        [$books, $total] = Book::search($q, $categoryId, $availability, $page, $perPage);
        $pages = max(1, (int) ceil($total / $perPage));
        $this->render('books/list', [
            'books' => $books, 'total' => $total, 'q' => $q, 'categoryId' => $categoryId,
            'availability' => $availability, 'page' => $page, 'pages' => $pages,
            'categories' => Category::all(),
        ]);
    }

    public function detail(): void
    {
        $this->requireLogin();
        $book = Book::find($this->intParam('id') ?? 0);
        if (!$book) {
            abort(404);
        }
        $reserved = Reservation::userOpen((int) current_user()['id'], (int) $book['id']);
        $freeCopies = $book['available_copies'] - Reservation::readyCount((int) $book['id']);
        $this->render('books/detail', compact('book', 'reserved', 'freeCopies'));
    }

    /** Printable barcode labels (admin). ?id= for one book, otherwise the whole catalogue. */
    public function labels(): void
    {
        $this->requireStaff();
        $id = $this->intParam('id');
        if ($id) {
            $book = Book::find($id);
            if (!$book) {
                abort(404);
            }
            $books = [$book];
        } else {
            [$books] = Book::search('', null, '', 1, 1000);
        }
        $this->render('books/labels', compact('books'));
    }

    public function export(): void
    {
        $this->requireStaff();
        [$books] = Book::search($this->input('q'), $this->intParam('category'), $this->input('availability'), 1, 100000);
        Csv::send('books.csv', ['isbn', 'title', 'author', 'publisher', 'year', 'category', 'total_copies', 'available_copies', 'description'],
            array_map(fn($b) => [$b['isbn'], $b['title'], $b['author'], $b['publisher'], $b['year'], $b['category_name'], $b['total_copies'], $b['available_copies'], $b['description']], $books));
    }

    /** A ready-to-fill CSV with the expected header and two example rows. */
    public function template(): void
    {
        $this->requireStaff();
        Csv::send('books_import_template.csv', Book::IMPORT_COLUMNS, [
            ['9780132350884', 'Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, 'Technology', 3, 'A handbook of agile software craftsmanship.'],
            ['9780141439518', 'Pride and Prejudice', 'Jane Austen', 'Penguin Classics', 1813, 'Fiction', 2, ''],
        ]);
    }

    public function import(): void
    {
        $this->requireStaff();
        $result = null;
        if ($this->isPost()) {
            $file = $_FILES['file'] ?? null;
            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
                flash('danger', 'Choose a CSV file to upload.');
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                flash('danger', 'The file is larger than 2 MB.');
            } elseif (strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'csv') {
                flash('danger', 'Only .csv files are accepted.');
            } else {
                [$header, $rows] = Csv::parseFile($file['tmp_name']);
                $missing = array_diff(['isbn', 'title', 'author'], $header);
                if ($missing) {
                    flash('danger', 'The header row must contain: isbn, title, author (optional: publisher, year, category, total_copies, description). Missing: ' . implode(', ', $missing));
                } else {
                    $result = Book::importRows($rows);
                    flash($result['created'] ? 'success' : 'info', "Import finished: {$result['created']} added, {$result['skipped']} skipped (ISBN already exists), " . count($result['errors']) . ' row(s) with errors.');
                }
            }
        }
        $this->render('books/import', compact('result'));
    }

    public function create(): void
    {
        $this->requireStaff();
        $form = ['total_copies' => '1'];
        if ($this->isPost()) {
            $form = array_map(fn($v) => is_string($v) ? $v : '', $_POST);
            $errors = Book::validate($form);
            [$cover, $coverErr] = BookCover::store($_FILES['cover'] ?? null);
            if ($coverErr) {
                $errors[] = $coverErr;
            }
            if (!$errors) {
                [$id, $err] = Book::create($form);
                if (!$err) {
                    if ($cover) {
                        Book::setCover((int) $id, $cover);
                    }
                    flash('success', 'Book added to the catalogue.');
                    redirect(url('books/detail', ['id' => $id]));
                }
                BookCover::delete($cover);
                $errors[] = $err;
            } else {
                BookCover::delete($cover);
            }
            foreach ($errors as $error) {
                flash('danger', $error);
            }
        }
        $this->render('books/form', ['form' => $form, 'categories' => Category::all(), 'editing' => false, 'book' => null]);
    }

    public function edit(): void
    {
        $this->requireStaff();
        $id = $this->intParam('id') ?? 0;
        $book = Book::find($id);
        if (!$book) {
            abort(404);
        }
        $form = array_map(fn($v) => $v === null ? '' : (string) $v, $book);
        if ($this->isPost()) {
            $form = array_map(fn($v) => is_string($v) ? $v : '', $_POST);
            $errors = Book::validate($form);
            [$cover, $coverErr] = BookCover::store($_FILES['cover'] ?? null);
            if ($coverErr) {
                $errors[] = $coverErr;
            }
            if (!$errors) {
                $err = Book::update($id, $form);
                if (!$err) {
                    if ($cover) {
                        Book::setCover($id, $cover);
                    } elseif (!empty($_POST['remove_cover'])) {
                        Book::setCover($id, null);
                    }
                    flash('success', 'Book updated.');
                    redirect(url('books/detail', ['id' => $id]));
                }
                BookCover::delete($cover);
                $errors[] = $err;
            } else {
                BookCover::delete($cover);
            }
            foreach ($errors as $error) {
                flash('danger', $error);
            }
        }
        $this->render('books/form', ['form' => $form, 'categories' => Category::all(), 'editing' => true, 'book' => $book]);
    }

    public function delete(): void
    {
        $this->requireAdmin();
        $this->requirePost();
        $id = $this->intParam('id') ?? 0;
        $err = Book::delete($id);
        if ($err) {
            flash('danger', $err);
            redirect(url('books/detail', ['id' => $id]));
        }
        flash('success', 'Book deleted.');
        redirect(url('books/index'));
    }
}
