<?php 

// Single-product and multi-id lookups on the storefront (detail, cart, buy paths).
// Category and Merchant hang their joins here; listing-only modules do not listen.
class ProductLookupFilter{

    use BuildsProductQuery;

    public bool $public = false;

    // Lookups rarely need request criteria; pass [] or omit. An explicit bag is
    // still accepted so callers stay consistent with ProductCatalogueFilter.
    public function __construct(?array $request = null){
        $this->request = $request !== null ? $request : [];
        $this->addSelect('products.*');
    }

}
