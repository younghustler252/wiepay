<?php 

// Back-office product lists. Same join surface as lookup, without storefront
// visibility or sales figures.
class ProductAdminFilter{

    use BuildsProductQuery;

    public bool $public = false;
    public string $search = '';
    public int $categoryId = 0;
    public string $merchant = '';

    public function __construct(?array $request = null){
        $this->request = $request !== null ? $request : [];
        $this->search = trim((string) ($this->request['q'] ?? $this->request['search'] ?? ''));
        $category = $this->request['category_id'] ?? $this->request['category'] ?? 0;
        $this->categoryId = is_numeric($category) ? (int) $category : 0;
        $this->merchant = trim((string) ($this->request['merchant'] ?? ''));
        $this->addSelect('products.*');
    }

}
