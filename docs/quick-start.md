# PostgreSQL quick start

After [installation](connections.md#installation), follow these steps on a test database.

Create a table. This example uses PostgreSQL syntax:

```sql
CREATE TABLE categories (
  id SERIAL PRIMARY KEY,
  name VARCHAR(120) NULL,
  updated_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL
);
```

If you are using MySQL or MariaDB, use `INT AUTO_INCREMENT PRIMARY KEY` for `id` instead.

Connect and define a model:

```php
require_once 'vendor/autoload.php';

Freshsauce\Model\Model::connectDb(
    'pgsql:host=127.0.0.1;port=5432;dbname=categorytest',
    'postgres',
    'postgres'
);

/**
 * @property int|null $id
 * @property string|null $name
 */
class Category extends Freshsauce\Model\Model
{
    protected static $_tableName = 'categories';
    protected static array $_casts = ['id' => 'integer'];
}
```

Create, read, update, and delete records:

```php
$category = new Category([
    'name' => 'Sci-Fi',
]);

if (!$category->save() || $category->id === null) {
    throw new RuntimeException('Could not create the category.');
}

$loaded = Category::getById($category->id) ?? throw new RuntimeException('Category missing.');
$loaded->name = 'Science Fiction';
$loaded->save();
$loaded->delete();
```
