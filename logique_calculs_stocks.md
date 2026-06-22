# Logique de Calcul des Stocks

## Vue d'ensemble

Le système de gestion des stocks repose sur une approche transactionnelle. Chaque opération (entrée, sortie, ajustement, inventaire) modifie le stock du produit selon des règles précises.

---

## 🔄 Types de Mouvements

### 1. Mouvements d'Entrée

**Description**: Augmentation du stock (achats, retours, production)

**Calcul**:

- Nouveau stock = Stock actuel + Quantité entrée
- Valeur unitaire = Prix d'achat

**Exemple**:

- Stock actuel: 50 unités
- Entrée: +25 unités
- Nouveau stock: 75 unités

### 2. Mouvements de Sortie

**Description**: Diminution du stock (ventes, pertes, consommation)

**Calcul**:

- Nouveau stock = Stock actuel - Quantité sortie
- Valeur unitaire = Prix de vente

**Exemple**:

- Stock actuel: 75 unités
- Sortie: -30 unités
- Nouveau stock: 45 unités

### 3. Mouvements d'Ajustement

**Description**: Corrections manuelles du stock

**Calcul**:

- Nouveau stock = Stock actuel + Quantité ajustée
- La quantité peut être positive ou négative
- Valeur unitaire = Prix d'achat

**Exemples**:

- Ajustement positif: +5 unités (erreur de comptabilité)
- Ajustement négatif: -3 unités (produits endommagés)

### 4. Mouvements d'Inventaire

**Description**: Mise à jour du stock lors de la clôture d'inventaire

**Calcul**:

- Nouveau stock = Stock physique compté
- Valeur unitaire = Prix d'achat

### 5. Mouvements Initiaux

**Description**: Stock de départ du produit

---

## 📊 Formules de Calcul

### Stock Initial

Le stock initial est déterminé par :

- Le dernier mouvement d'inventaire si un inventaire existe
- Sinon, le mouvement initial du produit
- Si aucun, le stock initial est 0

### Total des Entrées

Somme de toutes les quantités des mouvements de type "entrée" depuis la date de création du dernier inventaire ou la date de stock initial.

### Total des Sorties

Somme de toutes les quantités des mouvements de type "sortie" depuis la date de création du dernier inventaire ou la date de stock initial.

### Total des Ajustements

Somme de toutes les quantités des mouvements de type "ajustement" depuis la date de création du dernier inventaire ou la date de stock initial.

### Stock Total Calculé

```
Stock total = Stock initial + Total entrées + Total ajustements
```

### Variation de Stock

```
Variation = Total entrées - Total sorties + Total ajustements
```

### Valeur Totale du Stock

```
Valeur totale = Stock actuel × Prix d'achat
```

---

## 🎯 Logique d'Inventaire

### 1. Initialisation d'un Inventaire

**Étapes**:

1. **Création de la session d'inventaire**
    - Nom, référence, date, utilisateur
    - Statut: "pending"

2. **Calcul du stock système pour chaque produit**
    - Stock système = Stock initial + Entrées - Sorties depuis dernier inventaire ou date de stock initial
    - Calcul détaillé par période

3. **Création (initialisation) des détails d'inventaire**
    - Stock système calculé
    - Stock physique initialisé à 0
    - Écart initial = 0 - Stock système
    - Valeur système = Stock système × Prix d'achat
    - Valeur physique initiale = 0
    - Écart valeur = 0 - Valeur système

### 2. Saisie des Comptages Physiques

**Mise à jour des détails**:

- Stock physique = Quantité comptée
- Valeur physique = Stock physique × Prix d'achat
- Écart = Stock physique - Stock système
- Écart valeur = Valeur physique - Valeur système

### 3. Clôture de l'Inventaire

**Étapes**:

1. **Création du mouvement d'inventaire**
    - Type: "inventory"
    - Quantité: Stock physique
    - Ancien stock: Stock système
    - Nouveau stock: Stock physique

2. **Création des ajustements si écart**
    - Si écart ≠ 0, créer mouvement d'ajustement
    - Quantité: Écart
    - Ancien stock: Stock système
    - Nouveau stock: Stock physique
    - Mise à jour du stock du produit

---

## 🔄 Flux de Calcul Complet

### Scénario: Cycle de Vie d'un Produit

1. **Initialisation**

    ```
    Stock initial: 100
    Mouvement: {type: 'initial', quantité: 100}
    ```

2. **Première Entrée**

    ```
    Stock avant: 100
    Entrée: +50
    Stock après: 150
    Mouvement: {type: 'in', quantité: 50, ancien_stock: 100, nouveau_stock: 150}
    ```

3. **Première Sortie**

    ```
    Stock avant: 150
    Sortie: -30
    Stock après: 120
    Mouvement: {type: 'out', quantité: 30, ancien_stock: 150, nouveau_stock: 120}
    ```

4. **Ajustement**

    ```
    Stock avant: 120
    Ajustement: +5
    Stock après: 125
    Mouvement: {type: 'ajust', quantité: 5, ancien_stock: 120, nouveau_stock: 125}
    ```

5. **Inventaire**
    ```
    Stock système: 125
    Stock physique compté: 130
    Écart: +5
    Mouvement inventaire: {type: 'inventory', quantité: 130, ancien_stock: 125, nouveau_stock: 130}
    Mouvement ajustement: {type: 'ajust', quantité: 5, ancien_stock: 125, nouveau_stock: 130}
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

## 📝 Résumé de la Logique

Le système calcule les stocks en suivant ces principes :

1. **Traçabilité**: Chaque modification de stock est enregistrée comme un mouvement
2. **Période de référence**: Les calculs se basent sur la date du dernier inventaire ou du mouvement initial
3. **Types d'opérations**: Entrées (+), sorties (-), ajustements (+/-), inventaires (remplacement)
4. **Double validation**: Stock calculé vs stock physique lors des inventaires
5. **Correction automatique**: Les écarts d'inventaire génèrent des ajustements automatiques

L'architecture garantit la cohérence entre les mouvements enregistrés et l'état actuel du stock tout en permettant une traçabilité complète de toutes les opérations.
