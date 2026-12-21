import { apiClient } from '../lib/apiClient';
import { Batch, BatchGroup } from '../models/types';

const toPayload = (b: Partial<Batch>) => ({
  recipe_id: b.recipeId,
  recipe_name: b.recipeName,
  lot: b.lot,
  status: b.status,
  batch_group_id: (b as any).batchGroupId,
  // Serialize ingredients with snake_case keys so the backend can find material_id
  input_materials: b.inputMaterials?.map(m => ({
    material_id: (m as any).materialId ?? (m as any).material_id,
    material_name: (m as any).materialName ?? (m as any).material_name,
    quantity: m.quantity,
    unit: m.unit,
    unit_price: (m as any).unitPrice ?? (m as any).unit_price,
  })),
  output_quantity: b.outputQuantity,
  output_unit: b.outputUnit,
  quality_score: b.qualityScore,
  operator_id: b.operatorId,
  operator_name: b.operatorName,
  started_at: b.startedAt,
  completed_at: b.completedAt,
});

export const batchService = {
  getAll: () => apiClient.get('/batches'),
  getById: (id: string | number) => apiClient.get(`/batches/${id}`),
  create: (batch: Partial<Batch>) => apiClient.post('/batches', toPayload(batch)),
  update: (id: string | number, batch: Partial<Batch>) => apiClient.put(`/batches/${id}`, toPayload(batch)),
  delete: (id: string | number) => apiClient.delete(`/batches/${id}`),
  addNote: (id: string | number, note: any) => apiClient.post(`/batches/${id}/notes`, note),
};

export const batchGroupService = {
  getAll: () => apiClient.get('/batch-groups'),
  create: (group: {
    recipeId: string; recipeName: string; batchCount: number;
    targetWeight: number; pieceWeightValue: number; createdBy?: string; date?: string; leftoverKg?: number;
    // the batches of the group, saved together with it (all or nothing)
    batches?: { startedAt?: string; outputQuantity?: number; note?: string; inputMaterials: any[] }[];
  }) => apiClient.post('/batch-groups', {
    recipe_id: group.recipeId,       // fix: was missing → group.recipeId always '' → print silently exits
    recipe_name: group.recipeName,
    batch_count: group.batchCount,
    target_weight: group.targetWeight,
    piece_weight_value: group.pieceWeightValue,
    created_by: group.createdBy,
    date: group.date,
    leftover_kg: group.leftoverKg,
    batches: group.batches?.map(b => ({
      started_at: b.startedAt,
      output_quantity: b.outputQuantity,
      output_unit: 'kg',
      note: b.note,
      input_materials: b.inputMaterials.map(m => ({
        material_id: m.materialId ?? m.material_id,
        material_name: m.materialName ?? m.material_name,
        quantity: m.quantity,
        unit: m.unit,
        unit_price: m.unitPrice ?? m.unit_price,
      })),
    })),
  }),
  updateStats: (id: string | number, stats: {
    piecesProduced?: number; leftoverQty?: number; leftoverUnit?: string;
  }) => apiClient.put(`/batch-groups/${id}`, {
    pieces_produced: stats.piecesProduced,
    leftover_qty: stats.leftoverQty,
    leftover_unit: stats.leftoverUnit,
  }),
  close: (id: string | number, leftoverKg: number) => apiClient.post(`/batch-groups/${id}/close`, { leftover_kg: leftoverKg }),
  delete: (id: string | number) => apiClient.delete(`/batch-groups/${id}`),
};
