import { useMemo, useState } from 'react';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useToast } from '@/hooks/use-toast';
import { inventoryService } from '@/services/inventoryService';
import { splitByWeight } from '@/lib/transportSplit';

interface Lot { id: string | number; name: string; lot?: string; quantity: number; unit: string; transportShare?: number | null }

/** Share one truck's transport fee between the lots that came on it. */
export function TransportDialog({ open, onOpenChange, items, onSaved }: {
  open: boolean; onOpenChange: (o: boolean) => void; items: Lot[]; onSaved: () => void;
}) {
  const { toast } = useToast();
  const [picked, setPicked] = useState<Set<string>>(new Set());
  const [total, setTotal] = useState('');
  const [transporter, setTransporter] = useState('');
  const [search, setSearch] = useState('');
  const [manual, setManual] = useState<Record<string, string>>({});
  const [saving, setSaving] = useState(false);

  const chosen = items.filter(i => picked.has(String(i.id)));
  const auto = useMemo(() => splitByWeight(Number(total) || 0, chosen.map(c => c.quantity)), [total, chosen]);
  const shareOf = (i: number) => {
    const m = manual[String(chosen[i].id)];
    return m !== undefined && m !== '' ? Number(m) || 0 : auto[i];
  };
  const sum = chosen.reduce((s, _, i) => s + shareOf(i), 0);
  const visible = items.filter(i => `${i.name} ${i.lot ?? ''}`.toLowerCase().includes(search.toLowerCase())).slice(0, 60);

  const toggle = (id: string) => setPicked(p => { const n = new Set(p); n.has(id) ? n.delete(id) : n.add(id); return n; });

  const save = async () => {
    setSaving(true);
    try {
      await inventoryService.saveTransport({
        transporter: transporter.trim() || null,
        lines: chosen.map((c, i) => ({ itemId: c.id, share: shareOf(i) })),
      });
      toast({ title: 'Transport fee saved', description: `${chosen.length} lot(s) updated.` });
      setPicked(new Set()); setTotal(''); setManual({}); setTransporter('');
      onOpenChange(false);
      onSaved();
    } catch (e: any) {
      toast({ title: 'Could not save', description: e?.message || 'Error', variant: 'destructive' });
    } finally { setSaving(false); }
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-w-2xl max-h-[90vh] overflow-y-auto">
        <DialogHeader><DialogTitle className="font-display">Transport fee (one truck)</DialogTitle></DialogHeader>
        <div className="grid grid-cols-2 gap-3">
          <div><Label>Total paid (DH)</Label><Input type="number" step="0.01" value={total} onChange={e => setTotal(e.target.value)} /></div>
          <div><Label>Transporter (optional)</Label><Input value={transporter} onChange={e => setTransporter(e.target.value)} /></div>
        </div>
        <div>
          <Label>1. Tick the lots that came on this truck</Label>
          <Input placeholder="Search ingredient or lot…" value={search} onChange={e => setSearch(e.target.value)} className="my-1" />
          <div className="border rounded-md max-h-48 overflow-y-auto divide-y">
            {visible.map(i => (
              <label key={String(i.id)} className="flex items-center gap-2 px-2 py-1 text-sm cursor-pointer">
                <input type="checkbox" checked={picked.has(String(i.id))} onChange={() => toggle(String(i.id))} />
                <span className="flex-1">{i.name}{i.lot ? ` · ${i.lot}` : ''}</span>
                <span className="text-muted-foreground">{i.quantity} {i.unit}</span>
              </label>
            ))}
          </div>
        </div>
        {chosen.length > 0 && (
          <div>
            <Label>2. Split by weight (you can change any amount)</Label>
            <div className="border rounded-md divide-y mt-1">
              {chosen.map((c, i) => (
                <div key={String(c.id)} className="flex items-center gap-2 px-2 py-1 text-sm">
                  <span className="flex-1">{c.name}{c.lot ? ` · ${c.lot}` : ''} <span className="text-muted-foreground">({c.quantity} {c.unit})</span></span>
                  <Input type="number" step="0.01" className="w-28 h-8" value={manual[String(c.id)] ?? String(auto[i])}
                    onChange={e => setManual(m => ({ ...m, [String(c.id)]: e.target.value }))} />
                  <span className="w-24 text-right text-xs text-muted-foreground">
                    +{c.quantity > 0 ? (shareOf(i) / c.quantity).toFixed(3) : '0'} DH/{c.unit}
                  </span>
                </div>
              ))}
            </div>
            <p className={`text-xs mt-1 ${Math.abs(sum - (Number(total) || 0)) > 0.01 ? 'text-destructive' : 'text-muted-foreground'}`}>
              Shares add up to DH{sum.toFixed(2)} of DH{(Number(total) || 0).toFixed(2)}
            </p>
          </div>
        )}
        <DialogFooter>
          <Button variant="outline" onClick={() => onOpenChange(false)}>Cancel</Button>
          <Button disabled={saving || chosen.length === 0 || !(Number(total) > 0)} onClick={save}>Save</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
