<?php
/** Category model. */
class Category
{
    public static function all(): array
    {
        return Database::all('SELECT c.*, (SELECT COUNT(*) FROM books b WHERE b.category_id = c.id) AS book_count FROM categories c ORDER BY c.name');
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    public static function create(string $name, string $description = ''): ?string
    {
        try {
            $id = Database::insert('INSERT INTO categories (name, description) VALUES (?, ?)', [trim($name), trim($description)]);
            Audit::log('category.create', 'category', $id, trim($name));
            return null;
        } catch (PDOException $ex) {
            return 'A category with that name already exists.';
        }
    }

    public static function update(int $id, string $name, string $description = ''): ?string
    {
        try {
            Database::run('UPDATE categories SET name=?, description=? WHERE id=?', [trim($name), trim($description), $id]);
            Audit::log('category.update', 'category', $id, trim($name));
            return null;
        } catch (PDOException $ex) {
            return 'A category with that name already exists.';
        }
    }

    /** Business rule: a category that still has books cannot be removed. */
    public static function delete(int $id): ?string
    {
        $count = (int) Database::scalar('SELECT COUNT(*) FROM books WHERE category_id = ?', [$id]);
        if ($count > 0) {
            return "Cannot delete: $count book(s) still belong to this category.";
        }
        $cat = self::find($id);
        Database::run('DELETE FROM categories WHERE id = ?', [$id]);
        Audit::log('category.delete', 'category', $id, $cat['name'] ?? '');
        return null;
    }

    /** Books per category (dashboard donut chart). */
    public static function distribution(): array
    {
        return Database::all("SELECT COALESCE(c.name, 'Uncategorised') AS name, COUNT(b.id) AS total "
            . 'FROM books b LEFT JOIN categories c ON c.id = b.category_id GROUP BY c.id, c.name ORDER BY total DESC');
    }
}
