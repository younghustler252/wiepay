<?php 

// Shared SQL assembly for the product purpose filters. Each filter keeps its own
// $select / $joins / $where / $request; this only builds the statement.
trait BuildsProductQuery{

    public string $table = 'products';
    public string $alias = 'products';
    public array $select = [];
    public array $joins = [];
    public array $where = [];
    public array $whereParams = [];
    public array $orders = [];
    public string $orderRaw = '';
    public array $request = [];

    public function addSelect(string $select){
        $this->select[] = $select;
        return $this;
    }

    public function addJoin(string $type, string $table, string $alias, string $on, array $params = []){
        $this->joins[] = [
            'type' => strtoupper($type) === 'INNER' ? 'INNER' : 'LEFT',
            'table' => $table,
            'alias' => $alias,
            'on' => $on,
            'params' => array_values($params),
        ];
        return $this;
    }

    public function addLeftJoin(string $table, string $alias, string $on, array $params = []){
        return $this->addJoin('LEFT', $table, $alias, $on, $params);
    }

    public function addInnerJoin(string $table, string $alias, string $on, array $params = []){
        return $this->addJoin('INNER', $table, $alias, $on, $params);
    }

    public function addWhere(string $sql, array $params = []){
        $this->where[] = $sql;
        foreach ($params as $param){
            $this->whereParams[] = $param;
        }
        return $this;
    }

    public function addCondition(string $sql, array $params = []){
        return $this->addWhere($sql, $params);
    }

    public function addOrder(string $column, string $direction = 'ASC'){
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $this->orders[] = [
            'column' => $column,
            'direction' => $direction,
        ];
        return $this;
    }

    public function setOrderRaw(string $sql){
        $this->orderRaw = trim($sql);
        return $this;
    }

    public function hasWheres(){
        return !empty($this->where);
    }

    public function hasOrders(){
        return $this->orderRaw !== '' || !empty($this->orders);
    }

    public function params(){
        $params = [];
        foreach ($this->joins as $join){
            foreach ($join['params'] as $param){
                $params[] = $param;
            }
        }
        foreach ($this->whereParams as $param){
            $params[] = $param;
        }

        return $params;
    }

    public function selectFromSql(){
        if (empty($this->select)){
            throw new Exception("A product query needs at least one select");
        }

        $sql = "SELECT " . implode(', ', $this->select)
            . " FROM {$this->table}";

        if ($this->alias !== '' && $this->alias !== $this->table){
            $sql .= " {$this->alias}";
        }

        foreach ($this->joins as $join){
            $sql .= " {$join['type']} JOIN {$join['table']} {$join['alias']} ON {$join['on']}";
        }

        return $sql;
    }

    public function whereSql(){
        return implode(' AND ', $this->where);
    }

    public function orderSql(){
        if ($this->orderRaw !== ''){
            return $this->orderRaw;
        }

        $parts = [];
        foreach ($this->orders as $order){
            $parts[] = $order['column'] . ' ' . $order['direction'];
        }

        return implode(', ', $parts);
    }

    public function build(){
        $sql = $this->selectFromSql();

        if ($this->hasWheres()){
            $sql .= ' WHERE ' . $this->whereSql();
        }

        if ($this->hasOrders()){
            $sql .= ' ORDER BY ' . $this->orderSql();
        }

        return $sql;
    }

}
