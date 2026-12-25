<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Opencart\Catalog\Model\Catalog\Category;

final class CategoryModelTest extends TestCase {
    private Category $model;

    protected function setUp(): void {
        $registry = OpenCartTestHelper::createLiveRegistry();
        $this->model = new Category($registry);
    }

    public function testGetCategoryValidVietnameseAndNotFound(): void {
        $cat = $this->model->getCategory(20);
        $this->assertNotEmpty($cat);
        $this->assertSame('Máy tính để bàn', $cat['name']);

        $missing = $this->model->getCategory(99999);
        $this->assertEmpty($missing);
    }

    public function testGetCategoriesRootAndChildren(): void {
        $roots = $this->model->getCategories(0);
        $this->assertGreaterThanOrEqual(8, count($roots));

        $children = $this->model->getCategories(20);
        $this->assertGreaterThanOrEqual(2, count($children));
    }

    public function testGetFiltersAndLayoutId(): void {
        $filters = $this->model->getFilters(20);
        $this->assertIsArray($filters);

        $layout = $this->model->getLayoutId(20);
        $this->assertIsInt($layout);
        $this->assertSame(0, $this->model->getLayoutId(99999));
    }
}
