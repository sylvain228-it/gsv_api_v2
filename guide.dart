// import 'package:flutter/material.dart';
// import 'package:flutter/services.dart';

// class TechnicalDocumentationPage extends StatefulWidget {
//   const TechnicalDocumentationPage({Key? key}) : super(key: key);

//   @override
//   State<TechnicalDocumentationPage> createState() =>
//       _TechnicalDocumentationPageState();
// }

// class _TechnicalDocumentationPageState extends State<TechnicalDocumentationPage>
//     with TickerProviderStateMixin {
//   late AnimationController _fadeController;
//   late AnimationController _slideController;
//   late Animation<double> _fadeAnimation;
//   late Animation<Offset> _slideAnimation;
//   bool _isDarkMode = false;
//   int _selectedSection = 0;

//   @override
//   void initState() {
//     super.initState();
//     _fadeController = AnimationController(
//       duration: const Duration(milliseconds: 800),
//       vsync: this,
//     );
//     _slideController = AnimationController(
//       duration: const Duration(milliseconds: 600),
//       vsync: this,
//     );

//     _fadeAnimation = Tween<double>(begin: 0.0, end: 1.0).animate(
//       CurvedAnimation(parent: _fadeController, curve: Curves.easeInOut),
//     );

//     _slideAnimation = Tween<Offset>(
//       begin: const Offset(0, 0.3),
//       end: Offset.zero,
//     ).animate(CurvedAnimation(parent: _slideController, curve: Curves.easeOut));

//     _fadeController.forward();
//     _slideController.forward();
//   }

//   @override
//   void dispose() {
//     _fadeController.dispose();
//     _slideController.dispose();
//     super.dispose();
//   }

//   void _toggleTheme() {
//     setState(() {
//       _isDarkMode = !_isDarkMode;
//     });
//   }

//   @override
//   Widget build(BuildContext context) {
//     return MaterialApp(
//       title: 'Documentation Technique GSV API',
//       theme: ThemeData(
//         useMaterial3: true,
//         brightness: Brightness.light,
//         colorScheme: ColorScheme.fromSeed(
//           seedColor: const Color(0xFF2E7D32),
//           brightness: Brightness.light,
//         ),
//         cardTheme: CardTheme(
//           elevation: 4,
//           shape: RoundedRectangleBorder(
//             borderRadius: BorderRadius.circular(16),
//           ),
//         ),
//       ),
//       darkTheme: ThemeData(
//         useMaterial3: true,
//         brightness: Brightness.dark,
//         colorScheme: ColorScheme.fromSeed(
//           seedColor: const Color(0xFF2E7D32),
//           brightness: Brightness.dark,
//         ),
//         cardTheme: CardTheme(
//           elevation: 8,
//           shape: RoundedRectangleBorder(
//             borderRadius: BorderRadius.circular(16),
//           ),
//         ),
//       ),
//       themeMode: _isDarkMode ? ThemeMode.dark : ThemeMode.light,
//       home: Scaffold(
//         body: CustomScrollView(
//           slivers: [
//             SliverAppBar(
//               expandedHeight: 200,
//               floating: false,
//               pinned: true,
//               backgroundColor: _isDarkMode
//                   ? Colors.grey[900]
//                   : Colors.green[50],
//               flexibleSpace: FlexibleSpaceBar(
//                 title: FadeTransition(
//                   opacity: _fadeAnimation,
//                   child: Text(
//                     'Documentation Technique',
//                     style: TextStyle(
//                       color: _isDarkMode ? Colors.white : Colors.green[800],
//                       fontWeight: FontWeight.bold,
//                     ),
//                   ),
//                 ),
//                 background: Container(
//                   decoration: BoxDecoration(
//                     gradient: LinearGradient(
//                       begin: Alignment.topLeft,
//                       end: Alignment.bottomRight,
//                       colors: _isDarkMode
//                           ? [Colors.grey[800]!, Colors.grey[900]!]
//                           : [Colors.green[200]!, Colors.green[400]!],
//                     ),
//                   ),
//                   child: Center(
//                     child: Icon(
//                       Icons.inventory_2,
//                       size: 80,
//                       color: _isDarkMode ? Colors.white70 : Colors.green[800],
//                     ),
//                   ),
//                 ),
//               ),
//               actions: [
//                 IconButton(
//                   icon: Icon(_isDarkMode ? Icons.light_mode : Icons.dark_mode),
//                   onPressed: _toggleTheme,
//                 ),
//               ],
//             ),
//             SliverToBoxAdapter(
//               child: FadeTransition(
//                 opacity: _fadeAnimation,
//                 child: SlideTransition(
//                   position: _slideAnimation,
//                   child: Padding(
//                     padding: const EdgeInsets.all(16.0),
//                     child: Column(
//                       crossAxisAlignment: CrossAxisAlignment.start,
//                       children: [
//                         _buildSectionSelector(),
//                         const SizedBox(height: 20),
//                         _buildSelectedSection(),
//                       ],
//                     ),
//                   ),
//                 ),
//               ),
//             ),
//           ],
//         ),
//       ),
//     );
//   }

//   Widget _buildSectionSelector() {
//     return Container(
//       height: 60,
//       child: ListView(
//         scrollDirection: Axis.horizontal,
//         children: [
//           _buildSectionChip(0, 'Vue d\'ensemble', Icons.dashboard),
//           _buildSectionChip(1, 'API Routes', Icons.api),
//           _buildSectionChip(2, 'Calculs Stocks', Icons.calculate),
//           _buildSectionChip(3, 'Base de Données', Icons.storage),
//           _buildSectionChip(4, 'Multi-Post', Icons.sync),
//         ],
//       ),
//     );
//   }

//   Widget _buildSectionChip(int index, String label, IconData icon) {
//     final isSelected = _selectedSection == index;
//     return GestureDetector(
//       onTap: () {
//         setState(() {
//           _selectedSection = index;
//         });
//         _slideController.reset();
//         _slideController.forward();
//       },
//       child: AnimatedContainer(
//         duration: const Duration(milliseconds: 300),
//         margin: const EdgeInsets.only(right: 8),
//         padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
//         decoration: BoxDecoration(
//           color: isSelected
//               ? (_isDarkMode ? Colors.green[700] : Colors.green[600])
//               : (_isDarkMode ? Colors.grey[700] : Colors.grey[200]),
//           borderRadius: BorderRadius.circular(20),
//         ),
//         child: Row(
//           mainAxisSize: MainAxisSize.min,
//           children: [
//             Icon(
//               icon,
//               size: 20,
//               color: isSelected
//                   ? Colors.white
//                   : (_isDarkMode ? Colors.white70 : Colors.grey[700]),
//             ),
//             const SizedBox(width: 8),
//             Text(
//               label,
//               style: TextStyle(
//                 color: isSelected
//                     ? Colors.white
//                     : (_isDarkMode ? Colors.white70 : Colors.grey[700]),
//                 fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
//               ),
//             ),
//           ],
//         ),
//       ),
//     );
//   }

//   Widget _buildSelectedSection() {
//     switch (_selectedSection) {
//       case 0:
//         return _buildOverviewSection();
//       case 1:
//         return _buildApiRoutesSection();
//       case 2:
//         return _buildStockCalculationsSection();
//       case 3:
//         return _buildDatabaseSection();
//       case 4:
//         return _buildMultiPostSection();
//       default:
//         return _buildOverviewSection();
//     }
//   }

//   Widget _buildOverviewSection() {
//     return Column(
//       crossAxisAlignment: CrossAxisAlignment.start,
//       children: [
//         _buildSectionTitle('Vue d\'ensemble du projet', Icons.info_outline),
//         _buildInfoCard(
//           'Architecture Générale',
//           'API Laravel 12 avec PHP 8.2 pour la gestion complète de stocks et ventes avec système multi-post intégré.',
//           Icons.architecture,
//         ),
//         _buildInfoCard(
//           'Technologies Principales',
//           '• Laravel 12.0 Framework\n• PHP 8.2\n• Laravel Sanctum (Auth)\n• Spatie Permissions\n• MySQL Database',
//           Icons.code,
//         ),
//         _buildInfoCard(
//           'Fonctionnalités Clés',
//           '• Gestion des produits et catégories\n• Suivi des mouvements de stock\n• Inventaires automatiques\n• Facturation et ventes\n• Synchronisation multi-post\n• Audit et permissions',
//           Icons.star,
//         ),
//       ],
//     );
//   }

//   Widget _buildApiRoutesSection() {
//     return Column(
//       crossAxisAlignment: CrossAxisAlignment.start,
//       children: [
//         _buildSectionTitle('Routes API', Icons.route),
//         _buildApiCard(
//           'Authentification',
//           'POST /api/auth/login\nPOST /api/auth/logout\nGET /api/auth/get-user-data',
//           Icons.lock,
//         ),
//         _buildApiCard(
//           'Administration (/api/admin/*)',
//           '• Produits: CRUD, import, alertes\n• Ventes: commandes, factures\n• Stocks: mouvements, ajustements\n• Inventaires: sessions, détails\n• Utilisateurs: rôles, permissions',
//           Icons.admin_panel_settings,
//         ),
//         _buildApiCard(
//           'Synchronisation',
//           'POST /api/synchron-to-server\nPOST /api/synchron-from-server\nPOST /api/mark-data-as-synced',
//           Icons.sync,
//         ),
//       ],
//     );
//   }

//   Widget _buildStockCalculationsSection() {
//     return Column(
//       crossAxisAlignment: CrossAxisAlignment.start,
//       children: [
//         _buildSectionTitle('Logique de Calcul des Stocks', Icons.calculate),
//         _buildCalculationCard(
//           'Mouvements de Stock',
//           'Entrées: stock += quantité\nSorties: stock -= quantité\nValeur unitaire: prix achat (entrée) / prix vente (sortie)',
//           Icons.trending_up,
//           Colors.green,
//         ),
//         _buildCalculationCard(
//           'Inventaires',
//           'Stock système = stock initial + entrées - sorties + ajustements\nÉcart = stock physique - stock système',
//           Icons.inventory,
//           Colors.blue,
//         ),
//         _buildWarningCard(
//           '⚠️ Problèmes Identifiés',
//           '• Double mise à jour du stock\n• Calcul écart incorrect (0 - stock au lieu de physique - système)\n• Valeur unitaire incohérente',
//         ),
//         _buildFormulaCard(
//           'Formules Correctes',
//           'stock_final = stock_initial + total_entrées - total_sorties + total_ajustements\nécart = stock_physique - stock_système\nvaleur_stock = stock_quantité × prix_unitaire',
//         ),
//       ],
//     );
//   }

//   Widget _buildDatabaseSection() {
//     return Column(
//       crossAxisAlignment: CrossAxisAlignment.start,
//       children: [
//         _buildSectionTitle('Base de Données', Icons.storage),
//         _buildInfoCard(
//           'Tables Principales',
//           '• users, roles, permissions\n• produits, familles, catégories\n• clients, supplyers\n• sales, sale_details, invoices\n• mouvements, stock_adjustments\n• inventaires, inventaire_details',
//           Icons.table_chart,
//         ),
//         _buildInfoCard(
//           'Champs de Synchronisation',
//           'Toutes les tables contiennent:\n• synced (boolean)\n• last_sync_time (timestamp)\n• saved_code (identifiant unique)',
//           Icons.sync,
//         ),
//       ],
//     );
//   }

//   Widget _buildMultiPostSection() {
//     return Column(
//       crossAxisAlignment: CrossAxisAlignment.start,
//       children: [
//         _buildSectionTitle('Système Multi-Post', Icons.sync_alt),
//         _buildInfoCard(
//           'Architecture de Sync',
//           'Jobs: SynchAllTablesJob\nTraits: SynchroTableDataIfIsConnectedTraitApi\nSécurité: API_SECRET_KEY',
//           Icons.cloud_sync,
//         ),
//         _buildInfoCard(
//           'Processus',
//           '1. Upload: Envoi données non synchronisées\n2. Download: Récupération nouvelles données\n3. Marquage: Confirmation synchronisation\n4. Automatisation: Job quotidien',
//           Icons.sync,
//         ),
//       ],
//     );
//   }

//   Widget _buildSectionTitle(String title, IconData icon) {
//     return Padding(
//       padding: const EdgeInsets.only(bottom: 16),
//       child: Row(
//         children: [
//           Icon(
//             icon,
//             size: 28,
//             color: _isDarkMode ? Colors.green[400] : Colors.green[700],
//           ),
//           const SizedBox(width: 12),
//           Text(
//             title,
//             style: TextStyle(
//               fontSize: 24,
//               fontWeight: FontWeight.bold,
//               color: _isDarkMode ? Colors.white : Colors.grey[800],
//             ),
//           ),
//         ],
//       ),
//     );
//   }

//   Widget _buildInfoCard(String title, String content, IconData icon) {
//     return AnimatedContainer(
//       duration: const Duration(milliseconds: 300),
//       margin: const EdgeInsets.only(bottom: 16),
//       child: Card(
//         child: Padding(
//           padding: const EdgeInsets.all(16),
//           child: Column(
//             crossAxisAlignment: CrossAxisAlignment.start,
//             children: [
//               Row(
//                 children: [
//                   Icon(
//                     icon,
//                     color: _isDarkMode ? Colors.green[400] : Colors.green[700],
//                   ),
//                   const SizedBox(width: 12),
//                   Expanded(
//                     child: Text(
//                       title,
//                       style: TextStyle(
//                         fontSize: 18,
//                         fontWeight: FontWeight.bold,
//                         color: _isDarkMode ? Colors.white : Colors.grey[800],
//                       ),
//                     ),
//                   ),
//                 ],
//               ),
//               const SizedBox(height: 12),
//               Text(
//                 content,
//                 style: TextStyle(
//                   fontSize: 14,
//                   color: _isDarkMode ? Colors.white70 : Colors.grey[600],
//                   height: 1.5,
//                 ),
//               ),
//             ],
//           ),
//         ),
//       ),
//     );
//   }

//   Widget _buildApiCard(String title, String content, IconData icon) {
//     return Container(
//       margin: const EdgeInsets.only(bottom: 16),
//       child: Card(
//         color: _isDarkMode ? Colors.grey[800] : Colors.green[50],
//         child: Padding(
//           padding: const EdgeInsets.all(16),
//           child: Column(
//             crossAxisAlignment: CrossAxisAlignment.start,
//             children: [
//               Row(
//                 children: [
//                   Icon(icon, color: Colors.green[600]),
//                   const SizedBox(width: 12),
//                   Text(
//                     title,
//                     style: TextStyle(
//                       fontSize: 16,
//                       fontWeight: FontWeight.bold,
//                       color: _isDarkMode ? Colors.white : Colors.grey[800],
//                     ),
//                   ),
//                 ],
//               ),
//               const SizedBox(height: 8),
//               Container(
//                 width: double.infinity,
//                 padding: const EdgeInsets.all(12),
//                 decoration: BoxDecoration(
//                   color: _isDarkMode ? Colors.grey[700] : Colors.white,
//                   borderRadius: BorderRadius.circular(8),
//                 ),
//                 child: Text(
//                   content,
//                   style: TextStyle(
//                     fontFamily: 'monospace',
//                     fontSize: 12,
//                     color: _isDarkMode ? Colors.green[300] : Colors.green[700],
//                   ),
//                 ),
//               ),
//             ],
//           ),
//         ),
//       ),
//     );
//   }

//   Widget _buildCalculationCard(
//     String title,
//     String content,
//     IconData icon,
//     Color color,
//   ) {
//     return Container(
//       margin: const EdgeInsets.only(bottom: 16),
//       child: Card(
//         color: _isDarkMode ? Colors.grey[800] : color.withOpacity(0.1),
//         child: Padding(
//           padding: const EdgeInsets.all(16),
//           child: Column(
//             crossAxisAlignment: CrossAxisAlignment.start,
//             children: [
//               Row(
//                 children: [
//                   Icon(icon, color: color),
//                   const SizedBox(width: 12),
//                   Text(
//                     title,
//                     style: TextStyle(
//                       fontSize: 16,
//                       fontWeight: FontWeight.bold,
//                       color: _isDarkMode ? Colors.white : Colors.grey[800],
//                     ),
//                   ),
//                 ],
//               ),
//               const SizedBox(height: 8),
//               Text(
//                 content,
//                 style: TextStyle(
//                   fontSize: 14,
//                   color: _isDarkMode ? Colors.white70 : Colors.grey[600],
//                   height: 1.5,
//                 ),
//               ),
//             ],
//           ),
//         ),
//       ),
//     );
//   }

//   Widget _buildWarningCard(String title, String content) {
//     return Container(
//       margin: const EdgeInsets.only(bottom: 16),
//       child: Card(
//         color: _isDarkMode ? Colors.red[900] : Colors.red[50],
//         child: Padding(
//           padding: const EdgeInsets.all(16),
//           child: Column(
//             crossAxisAlignment: CrossAxisAlignment.start,
//             children: [
//               Text(
//                 title,
//                 style: TextStyle(
//                   fontSize: 16,
//                   fontWeight: FontWeight.bold,
//                   color: Colors.red[700],
//                 ),
//               ),
//               const SizedBox(height: 8),
//               Text(
//                 content,
//                 style: TextStyle(
//                   fontSize: 14,
//                   color: _isDarkMode ? Colors.red[200] : Colors.red[700],
//                   height: 1.5,
//                 ),
//               ),
//             ],
//           ),
//         ),
//       ),
//     );
//   }

//   Widget _buildFormulaCard(String title, String content) {
//     return Container(
//       margin: const EdgeInsets.only(bottom: 16),
//       child: Card(
//         color: _isDarkMode ? Colors.blue[900] : Colors.blue[50],
//         child: Padding(
//           padding: const EdgeInsets.all(16),
//           child: Column(
//             crossAxisAlignment: CrossAxisAlignment.start,
//             children: [
//               Row(
//                 children: [
//                   Icon(Icons.functions, color: Colors.blue[700]),
//                   const SizedBox(width: 12),
//                   Text(
//                     title,
//                     style: TextStyle(
//                       fontSize: 16,
//                       fontWeight: FontWeight.bold,
//                       color: Colors.blue[700],
//                     ),
//                   ),
//                 ],
//               ),
//               const SizedBox(height: 8),
//               Container(
//                 width: double.infinity,
//                 padding: const EdgeInsets.all(12),
//                 decoration: BoxDecoration(
//                   color: _isDarkMode ? Colors.blue[800] : Colors.blue[100],
//                   borderRadius: BorderRadius.circular(8),
//                 ),
//                 child: Text(
//                   content,
//                   style: TextStyle(
//                     fontFamily: 'monospace',
//                     fontSize: 13,
//                     color: _isDarkMode ? Colors.blue[200] : Colors.blue[800],
//                     height: 1.6,
//                   ),
//                 ),
//               ),
//             ],
//           ),
//         ),
//       ),
//     );
//   }
// }
