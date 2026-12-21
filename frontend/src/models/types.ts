// ============ ENUMS ============
export type UserRole = 'admin' | 'supervisor' | 'operator';

export type Permission =
  | 'inventory.read' | 'inventory.write'
  | 'recipes.read' | 'recipes.write'
  | 'batches.read' | 'batches.write'
  | 'pieces.read' | 'pieces.write'
  | 'leftover.read' | 'leftover.write'
  | 'estimation.read' | 'estimation.write'
  | 'quality.read' | 'quality.write'
  | 'sales.read' | 'sales.write'
  | 'products.read' | 'products.write'
  | 'finishing.read' | 'finishing.write'
  | 'finished_goods.read' | 'finished_goods.write'
  | 'money.read'
  | 'scan.read'
  | 'users.read' | 'users.write'
  | 'suppliers.read' | 'suppliers.write'
  | 'customers.read' | 'customers.write'
  | 'analytics.read'
  | 'permissions.read' | 'permissions.write';

export type MaterialType = 'raw' | 'packaging' | 'Box' | 'Case' | 'Vacbag' | 'Label' | 'Ticket' | 'Wrap' | 'Wax' | 'leftover' | 'product';
export type BatchStatus = 'completed' | 'failed';
export type OrderStatus = 'pending' | 'partial' | 'paid' | 'shipped' | 'cancelled';

// ============ CHANGE HISTORY ============
export interface ChangeRecord {
  id: string;
  field: string;
  oldValue: string;
  newValue: string;
  changedBy: string;
  changedAt: string;
}

// ============ ENTITIES ============
export interface PermissionEntity {
  id: string | number;
  name: string;
  description?: string;
  createdAt?: string;
  updatedAt?: string;
}

export interface User {
  id: string;
  name: string;
  email: string;
  role: UserRole;
  language?: 'en' | 'fr'; // interface language chosen in the Users tab
  isOwner?: boolean; // the owner is always admin and cannot be changed or deleted
  avatar?: string;
  permissions: Permission[];
}

export interface Supplier {
  id: string;
  name: string;
  contact: string;
  email: string;
}

export interface InventoryItem {
  id: string;
  name: string;
  type: MaterialType;
  quantity: number;
  unit: string;
  price: number;
  transportPerKg?: number;
  costPerKg?: number;
  supplier: string;
  supplierId: string;
  lot?: string;
  category?: string | null; // dairy_fat | salt_emulsifier | texture_filler | additive (raw only)
  fatPct?: number | string | null; // per 100 g, dairy & fats only
  proteinPct?: number | string | null;
  bestBefore?: string;
  code?: string;
  status: 'ok' | 'low' | 'out';
  minStock: number;
  leadTimeDays?: number;
  createdAt: string;
  updatedAt: string;
  history?: ChangeRecord[];
}

export interface RecipeIngredient {
  materialId: string;
  materialName: string;
  quantity: number;
  unit: string;
  unitPrice: number;
}

export interface Recipe {
  id: string;
  name: string;
  description: string;
  cheeseType?: 'mozzarella' | 'fondue' | null;
  targetTemp?: number | null; // degrees C to reach
  phMin?: number | null;
  phMax?: number | null;
  defaultWaterKg?: number | null; // water per batch, editable on each batch
  targetWeight: number;
  recipeStatus: 'semi_final' | 'final';
  hidden?: boolean; // hidden from the Recipes list until "Show hidden"
  packages: Array<{ id: string; name: string; quantity: number }>;
  steps: string[];
  ingredients: RecipeIngredient[];
  version: number;
  createdAt: string;
  updatedAt: string;
  history?: ChangeRecord[];
}

export interface BatchNote {
  id: string;
  text: string;
  author: string;
  createdAt: string;
}

export interface Batch {
  id: string;
  batchGroupId?: string;
  recipeId: string;
  recipeName: string;
  lot?: string;
  status: BatchStatus;
  inputMaterials: RecipeIngredient[];
  outputQuantity: number;
  outputUnit: string;
  qualityScore?: number;
  qualityControl?: QualityControl | null;
  notes: BatchNote[];
  startedAt: string;
  completedAt?: string;
  operatorId: string;
  operatorName: string;
}

export interface BatchGroup {
  id: string;
  recipeId: string;
  recipeName: string;
  batchCount: number;
  targetWeight: number;
  pieceWeightValue: number;
  piecesProduced?: number;
  leftoverQty?: number;
  leftoverUnit?: string;
  usedKg?: number;
  closedAt?: string | null;
  createdBy?: string;
  createdAt: string;
  batches?: Batch[];
}

export interface QualityControl {
  id: string;
  batchId: string;
  taste: number;
  texture: number;
  smell: number;
  overallScore: number;
  approved: boolean;
  evaluatedBy: string | number;
  evaluator: string;
  evaluatedAt: string;
  notes: string;
}

export interface Customer {
  id: string;
  name: string;
  email: string;
  phone: string;
  address: string;
}

export interface OrderItem {
  id?: number;
  productName: string;
  quantity: number;
  unitPrice: number;
  total: number;
  finishedProductId?: number;
  unit?: 'piece' | 'carton';
  piecesPerUnit?: number; // pieces in one sold unit (carton size, else 1)
  pieceUnitPrice?: number | null; // catalog price of one loose piece (box lines only)
}

export interface Payment {
  id: string;
  amount: number;
  paidAt: string;   // T12.7.8: was `date`, API returns paid_at → paidAt
  method: string;
}

export interface ReturnItem {
  id: string;
  orderItemId?: number | null;
  productName: string;
  quantity: number;
  unit?: 'piece' | 'carton' | 'loose'; // loose = loose pieces taken out of a box line
  pieces?: number; // quantity expressed in pieces
  reason: string;
  refundAmount: number;
  returnedAt: string; // T12.7.8: was `date`, API returns returned_at → returnedAt
}

export interface Order {
  id: string;
  customerId: string;
  customerName: string;
  items: OrderItem[];
  totalAmount: number;
  amountPaid: number;
  amountReturned: number;
  status: OrderStatus;
  documentType?: 'facture' | 'devis' | 'order';
  docNumber?: string | null;
  convertedToId?: number | null;
  payments: Payment[];
  returns: ReturnItem[];
  createdAt: string;
  paidAt?: string;
}

export interface Notification {
  id: string | number;
  title: string;
  message: string;
  type: 'warning' | 'error' | 'info' | 'success';
  readBy?: (string | number)[];
  createdAt: string;
}

