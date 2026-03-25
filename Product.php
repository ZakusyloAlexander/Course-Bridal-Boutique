<?php
class Product {
    private $pdo;
    public function __construct($pdo){ $this->pdo = $pdo; }

    private function normalizePhotoUrl($photoUrl, $dressId = 0, $style = 'A-line'){
        return null;
    }

    public function all($sortBy = 'dress_id', $direction = 'DESC', $filters = []){
        $filters = array_merge([
            'category_id' => null,
            'style' => null,
            'size' => null,
            'min_price' => null,
            'max_price' => null,
            'q' => null
        ], $filters);

        $allowedSort = ['dress_id', 'dress_name', 'price', 'stock_count'];
        if (!in_array($sortBy, $allowedSort, true)) $sortBy = 'dress_id';
        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        $where = [];
        $params = [];

        if (!empty($filters['category_id'])) {
            $where[] = 'd.category_id = ?';
            $params[] = (int)$filters['category_id'];
        }
        if (!empty($filters['style'])) {
            $where[] = 'd.style = ?';
            $params[] = $filters['style'];
        }
        if (!empty($filters['size'])) {
            $where[] = '? BETWEEN d.size_min AND d.size_max';
            $params[] = (int)$filters['size'];
        }
        if ($filters['min_price'] !== '' && $filters['min_price'] !== null) {
            $where[] = 'd.price >= ?';
            $params[] = (float)$filters['min_price'];
        }
        if ($filters['max_price'] !== '' && $filters['max_price'] !== null) {
            $where[] = 'd.price <= ?';
            $params[] = (float)$filters['max_price'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(d.dress_name LIKE ? OR d.description LIKE ?)';
            $needle = '%' . $filters['q'] . '%';
            $params[] = $needle;
            $params[] = $needle;
        }

        $sql = "SELECT d.*, c.category_name, s.supplier_name
                FROM dresses d
                LEFT JOIN categories c ON c.category_id = d.category_id
                LEFT JOIN suppliers s ON s.supplier_id = d.supplier_id
                WHERE d.in_stock = 1";
        if ($where) {
            $sql .= ' AND ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY d.$sortBy $direction";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find($dressId){
        $stmt = $this->pdo->prepare("SELECT d.*, c.category_name, s.supplier_name FROM dresses d
                                     LEFT JOIN categories c ON c.category_id = d.category_id
                                     LEFT JOIN suppliers s ON s.supplier_id = d.supplier_id
                                     WHERE d.dress_id = ?");
        $stmt->execute([(int)$dressId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($data){
        $style = (string)($data['style'] ?? 'A-line');
        $stmt = $this->pdo->prepare(
            "INSERT INTO dresses (category_id, supplier_id, dress_name, brand, style, color, size_min, size_max, price, description, photo_url, in_stock, stock_count)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            (int)$data['category_id'],
            !empty($data['supplier_id']) ? (int)$data['supplier_id'] : null,
            trim($data['dress_name']),
            trim((string)($data['brand'] ?? '')),
            $style,
            trim($data['color']),
            (int)$data['size_min'],
            (int)$data['size_max'],
            (float)$data['price'],
            trim($data['description']),
            $this->normalizePhotoUrl($data['photo_url'] ?? '', 0, $style),
            !empty($data['in_stock']) ? 1 : 0,
            (int)$data['stock_count']
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update($dressId, $data){
        $style = (string)($data['style'] ?? 'A-line');
        $stmt = $this->pdo->prepare(
            "UPDATE dresses
             SET category_id=?, supplier_id=?, dress_name=?, brand=?, style=?, color=?, size_min=?, size_max=?, price=?, description=?, photo_url=?, in_stock=?, stock_count=?
             WHERE dress_id=?"
        );
        return $stmt->execute([
            (int)$data['category_id'],
            !empty($data['supplier_id']) ? (int)$data['supplier_id'] : null,
            trim($data['dress_name']),
            trim((string)($data['brand'] ?? '')),
            $style,
            trim($data['color']),
            (int)$data['size_min'],
            (int)$data['size_max'],
            (float)$data['price'],
            trim($data['description']),
            $this->normalizePhotoUrl($data['photo_url'] ?? '', (int)$dressId, $style),
            !empty($data['in_stock']) ? 1 : 0,
            (int)$data['stock_count'],
            (int)$dressId
        ]);
    }

    public function delete($dressId){
        $stmt = $this->pdo->prepare("DELETE FROM dresses WHERE dress_id = ?");
        return $stmt->execute([(int)$dressId]);
    }
}
?>
