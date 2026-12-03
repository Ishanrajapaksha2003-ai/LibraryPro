<?php
/** FR6 - Category management (admin). */
class CategoriesController extends Controller
{
    public function index(): void
    {
        $this->requireStaff();
        $this->render('categories/list', ['categories' => Category::all()]);
    }

    public function create(): void
    {
        $this->requireStaff();
        $form = ['name' => '', 'description' => ''];
        if ($this->isPost()) {
            $form = ['name' => $this->input('name'), 'description' => $this->input('description')];
            if (mb_strlen($form['name']) < 2) {
                flash('danger', 'Category name must be at least 2 characters.');
            } else {
                $err = Category::create($form['name'], $form['description']);
                if (!$err) {
                    flash('success', 'Category created.');
                    redirect(url('categories/index'));
                }
                flash('danger', $err);
            }
        }
        $this->render('categories/form', ['form' => $form, 'editing' => false, 'id' => null]);
    }

    public function edit(): void
    {
        $this->requireStaff();
        $id = $this->intParam('id') ?? 0;
        $cat = Category::find($id);
        if (!$cat) {
            abort(404);
        }
        $form = ['name' => $cat['name'], 'description' => $cat['description'] ?? ''];
        if ($this->isPost()) {
            $form = ['name' => $this->input('name'), 'description' => $this->input('description')];
            if (mb_strlen($form['name']) < 2) {
                flash('danger', 'Category name must be at least 2 characters.');
            } else {
                $err = Category::update($id, $form['name'], $form['description']);
                if (!$err) {
                    flash('success', 'Category updated.');
                    redirect(url('categories/index'));
                }
                flash('danger', $err);
            }
        }
        $this->render('categories/form', ['form' => $form, 'editing' => true, 'id' => $id]);
    }

    public function delete(): void
    {
        $this->requireStaff();
        $this->requirePost();
        $err = Category::delete($this->intParam('id') ?? 0);
        flash($err ? 'danger' : 'success', $err ?: 'Category deleted.');
        redirect(url('categories/index'));
    }
}
