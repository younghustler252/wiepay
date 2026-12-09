<?php 

// Storefront product listing: shop, home and related. Category, Merchant and
// CheckoutModule reshape this via add_filter — there is no purpose flag to check.
class ProductCatalogueFilter{

    use BuildsProductQuery;

    public bool $public = true;
    public string $search = '';
    public int $categoryId = 0;
    public string $sort = 'latest';
    public float $minPrice = 0.0;
    public float $maxPrice = 0.0;
    public string $merchant = '';
    public int $excludeId = 0;

    // Pass a bag to fix the query (home, related); omit to read $_REQUEST.
    public function __construct(?array $request = null){
        $this->request = $request !== null ? $request : $_REQUEST;
        $this->hydrateFromRequest($this->request);
        $this->addSelect('products.*');
        $this->addWhere('products.status = ?', ['published']);
        $this->applyProductConstraints();
    }

    public function hydrateFromRequest(array $request){
        $this->request = $request;
        $category = $request['category_id'] ?? $request['category'] ?? 0;
        $this->search = trim((string) ($request['q'] ?? $request['search'] ?? ''));
        $this->categoryId = is_numeric($category) ? (int) $category : 0;
        $this->sort = (string) ($request['sort'] ?? 'latest');
        $this->setPriceRange((float) ($request['min_price'] ?? 0), (float) ($request['max_price'] ?? 0));
        $this->setMerchant((string) ($request['merchant'] ?? ''));
        $this->setExcludeId((int) ($request['exclude_id'] ?? 0));

        return $this;
    }

    public function setSort(string $sort){
        $this->sort = $sort;
        return $this;
    }

    public function setCategory(int $categoryId){
        $this->categoryId = $categoryId;
        return $this;
    }

    public function setPriceRange(float $minimum, float $maximum){
        $minimum = $minimum > 0 ? $minimum : 0.0;
        $maximum = $maximum > 0 ? $maximum : 0.0;

        if ($minimum > 0 && $maximum > 0 && $minimum > $maximum){
            $swap = $minimum;
            $minimum = $maximum;
            $maximum = $swap;
        }

        $this->minPrice = $minimum;
        $this->maxPrice = $maximum;

        return $this;
    }

    public function setMerchant(string $merchant){
        $this->merchant = trim($merchant);
        return $this;
    }

    public function setExcludeId(int $excludeId){
        $this->excludeId = $excludeId > 0 ? $excludeId : 0;
        return $this;
    }

    public function hasPriceRange(){
        return $this->minPrice > 0 || $this->maxPrice > 0;
    }

    public function applyProductConstraints(){
        if ($this->search !== ''){
            $like = '%' . $this->search . '%';
            $this->addWhere('(products.name LIKE ? OR products.description LIKE ?)', [$like, $like]);
        }

        if ($this->minPrice > 0){
            $this->addWhere('products.price >= ?', [$this->minPrice]);
        }

        if ($this->maxPrice > 0){
            $this->addWhere('products.price <= ?', [$this->maxPrice]);
        }

        if ($this->excludeId > 0){
            $this->addWhere('products.id <> ?', [$this->excludeId]);
        }

        if (!$this->hasOrders()){
            $this->setOrderRaw($this->defaultOrderSql($this->sort));
        }

        return $this;
    }

    public function defaultOrderSql(string $sort){
        $clauses = [
            'latest' => 'products.created_at DESC, products.id DESC',
            'price_desc' => 'products.price DESC, products.id DESC',
            'price_asc' => 'products.price ASC, products.id DESC',
            'name_asc' => 'products.name ASC, products.id DESC',
            'name_desc' => 'products.name DESC, products.id DESC',
        ];

        return $clauses[$sort] ?? $clauses['latest'];
    }

}
