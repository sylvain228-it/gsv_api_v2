# Documentation Technique - Logique de Calcul des Stocks

## Vue d'ensemble

Le système de gestion des stocks de GSV API repose sur une approche transactionnelle basée sur les mouvements de stock. Chaque opération (entrée, sortie, ajustement, inventaire) est enregistrée comme un mouvement avec un impact quantifiable sur le stock du produit.

---

## 📦 Structure des Données

### Tables Principales

- **`produits`**: Stock actuel du produit (`stock`)
- **`mouvements`**: Historique de tous les mouvements
- **`stock_adjustments`**: Ajustements de stock détaillés
- **`inventaires`**: Sessions d'inventaire
- **`inventaire_details`**: Détails par produit des inventaires

---

## 🔄 Types de Mouvements

### 1. Mouvements d'Entrée (`type = 'in'`)

**Description**: Augmentation du stock (achats, retours, production)

**Calcul**:

```php
$new_stock = $produit->stock + $quantity;
```

**Valeur unitaire**: Prix d'achat (`purchase_price`)

**Exemple**:

- Stock actuel: 50 unités
- Entrée: +25 unités
- Nouveau stock: 75 unités

### 2. Mouvements de Sortie (`type = 'out'`)

**Description**: Diminution du stock (ventes, pertes, consommation)

**Calcul**:

```php
$new_stock = $produit->stock - $quantity;
```

**Valeur unitaire**: Prix de vente (`price`)

**Exemple**:

- Stock actuel: 75 unités
- Sortie: -30 unités
- Nouveau stock: 45 unités

### 3. Mouvements d'Ajustement (`type = 'ajust'`)

**Description**: Corrections manuelles du stock

**Calcul**:

```php
// La quantité peut être positive ou négative
$new_stock = $produit->stock + $quantity;
```

**Valeur unitaire**: Prix d'achat (`purchase_price`)

**Exemples**:

- Ajustement positif: +5 unités (erreur de comptabilité)
- Ajustement négatif: -3 unités (produits endommagés)

### 4. Mouvements d'Inventaire (`type = 'inventory'`)

**Description**: Mise à jour du stock lors de la clôture d'inventaire

**Calcul**:

```php
$new_stock = $stock_physique_compté;
```

**Valeur unitaire**: Prix d'achat (`purchase_price`)

### 5. Mouvements Initiaux (`type = 'initial'`)

**Description**: Stock de départ du produit

---

## 📊 Formules de Calcul

### Stock Initial

```php
public function initStock()
{
    // Recherche du dernier inventaire
    $lastInventory = $this->lastInventaire();

    if ($lastInventory) {
        // Stock basé sur le dernier mouvement d'inventaire
        $inventoryMovement = $this->mouvements()
            ->where('type', 'inventory')
            ->where('date', '>=', $this->initStockDate())
            ->first();
        return $inventoryMovement ? $inventoryMovement->quantity : 0;
    } else {
        // Stock basé sur le mouvement initial
        $initialMovement = $this->mouvements()
            ->where('type', 'initial')
            ->first();
        return $initialMovement ? $initialMovement->quantity : 0;
    }
}
```

### Total des Entrées

```php
public function inStock()
{
    return $this->mouvements()
        ->where('type', 'in')
        ->where('date', '>=', $this->initStockDate())
        ->sum('quantity');
}
```

### Total des Sorties

```php
public function outStock()
{
    return $this->mouvements()
        ->where('type', 'out')
        ->where('date', '>=', $this->initStockDate())
        ->sum('quantity');
}
```

### Total des Ajustements

```php
public function stockAjusts()
{
    return $this->mouvements()
        ->where('type', 'ajust')
        ->where('date', '>=', $this->initStockDate())
        ->sum('quantity');
}
```

### Stock Total Calculé

```php
public function totalStock()
{
    return $this->initStock() + $this->inStock() + $this->stockAjusts();
}
```

### Variation de Stock

```php
public function variationStock()
{
    return $this->inStock() - $this->outStock() + $this->stockAjusts();
}
```

### Valeur Totale du Stock

```php
public function totalStockValue()
{
    return $this->stock * $this->purchase_price;
}
```

---

## 🎯 Logique d'Inventaire

### 1. Initialisation d'un Inventaire

**Étapes**:

1. **Création de la session d'inventaire**

    ```php
    $inventory = Inventaire::create([
        'name' => $request->name,
        'reference' => $request->reference,
        'date' => $request->date,
        'user_id' => Auth::id(),
        'status' => 'pending'
    ]);
    ```

2. **Calcul du stock système pour chaque produit**

    ```php
    // Stock système = stock initial + entrées - sorties depuis dernier inventaire
    $stockSysteme = $product->stock;

    // Calcul détaillé
    $totalIn = $product->mouvements()
        ->where('type', 'in')
        ->where('date', '<', $inventory->date)
        ->sum('quantity');

    $totalOut = $product->mouvements()
        ->where('type', 'out')
        ->where('date', '<', $inventory->date)
        ->sum('quantity');
    ```

3. **Création des détails d'inventaire**
    ```php
    InventaireDetail::create([
        'inventaire_id' => $inventory->id,
        'produit_id' => $product->id,
        'stock_systeme' => $stockSysteme,
        'stock_physique' => 0, // Sera renseigné lors du comptage
        'ecart' => 0 - $stockSysteme,
        'valeur_systeme' => $stockSysteme * $product->purchase_price,
        'valeur_physique' => 0,
        'ecart_valeur' => 0 - ($stockSysteme * $product->purchase_price)
    ]);
    ```

### 2. Saisie des Comptages Physiques

**Mise à jour des détails**:

```php
$detail->stock_physique = $stockPhysique;
$detail->valeur_physique = $stockPhysique * $product->purchase_price;
$detail->ecart = $stockPhysique - $detail->stock_systeme;
$detail->ecart_valeur = $detail->valeur_physique - $detail->valeur_systeme;
```

### 3. Clôture de l'Inventaire

**Étapes**:

1. **Création du mouvement d'inventaire**

    ```php
    Mouvement::create([
        'produit_id' => $detail->produit_id,
        'type' => 'inventory',
        'quantity' => $detail->stock_physique,
        'old_stock' => $product->stock,
        'new_stock' => $detail->stock_physique,
        'unit_price' => $product->purchase_price,
        'motif' => "Inventaire : {$inventory->reference}"
    ]);
    ```

2. **Création des ajustements si écart**
    ```php
    if ($detail->ecart != 0) {
        Mouvement::create([
            'produit_id' => $detail->produit_id,
            'type' => 'ajust',
            'quantity' => $detail->ecart,
            'old_stock' => $product->stock,
            'new_stock' => $product->stock + $detail->ecart,
            'unit_price' => $product->purchase_price,
            'motif' => "Ajustement d'inventaire : {$inventory->reference}"
        ]);

        // Mise à jour du stock du produit
        $product->stock = $product->stock + $detail->ecart;
        $product->update();
    }
    ```

---

## ⚠️ Points d'Attention et Problèmes Identifiés

### 1. Double Mise à Jour du Stock

**Problème**: Dans certains cas, le stock est mis à jour deux fois (mouvement + mise à jour directe).

**Solution recommandée**: Unifier la logique pour que seul le mouvement mette à jour le stock.

### 2. Calcul d'Écart Incorrect

**Problème actuel**:

```php
$ecart = 0 - $stockSysteme; // ❌ Toujours négatif
```

**Correction**:

```php
$ecart = $stockPhysique - $stockSysteme; // ✅ Écart réel
```

### 3. Valeur Unitaire Incohérente

**Problème**: Utilisation de prix d'achat pour les sorties (ventes).

**Recommandation**: Utiliser le prix de vente pour les sorties et prix d'achat pour les entrées.

---

## 🔄 Flux de Calcul Complet

### Scénario: Cycle de Vie d'un Produit

1. **Initialisation**

    ```
    Stock initial: 100
    Mouvement: {type: 'initial', quantity: 100}
    ```

2. **Première Entrée**

    ```
    Stock avant: 100
    Entrée: +50
    Stock après: 150
    Mouvement: {type: 'in', quantity: 50, old_stock: 100, new_stock: 150}
    ```

3. **Première Sortie**

    ```
    Stock avant: 150
    Sortie: -30
    Stock après: 120
    Mouvement: {type: 'out', quantity: 30, old_stock: 150, new_stock: 120}
    ```

4. **Ajustement**

    ```
    Stock avant: 120
    Ajustement: +5
    Stock après: 125
    Mouvement: {type: 'ajust', quantity: 5, old_stock: 120, new_stock: 125}
    ```

5. **Inventaire**
    ```
    Stock système: 125
    Stock physique compté: 130
    Écart: +5
    Mouvement inventaire: {type: 'inventory', quantity: 130, old_stock: 125, new_stock: 130}
    Mouvement ajustement: {type: 'ajust', quantity: 5, old_stock: 125, new_stock: 130}
    ```

---

## 📈 Formules Récapitulatives

### Stock Final

```
stock_final = stock_initial + total_entrées - total_sorties + total_ajustements
```

### Écart d'Inventaire

```
écart = stock_physique - stock_système
```

### Valeur d'Écart

```
valeur_écart = écart × prix_unitaire_achat
```

### Variation Période

```
variation = entrées_période - sorties_période + ajustements_période
```

---

## 🛠️ Recommandations d'Amélioration

1. **Centraliser la logique de calcul**: Créer un service dédié pour éviter la duplication
2. **Valider les stocks négatifs**: Empêcher les sorties qui dépassent le stock disponible
3. **Historique complet**: Assurer la traçabilité de tous les mouvements
4. **Audit automatique**: Vérifier la cohérence entre stock calculé et stock enregistré
5. **Gestion des lots**: Ajouter la notion de date de péremption/lot pour la rotation

---

## 📝 Conclusion

La logique de calcul des stocks de GSV API est basée sur une approche transactionnelle robuste qui garantit la traçabilité de toutes les opérations. Cependant, quelques corrections sont nécessaires pour assurer la cohérence des calculs, notamment dans la gestion des écarts d'inventaire et la mise à jour des stocks.

L'architecture actuelle permet une bonne flexibilité tout en maintenant l'intégrité des données à travers les mouvements de stock enregistrés.
