import React, { useCallback, useEffect, useState } from 'react';

import axios from 'axios';
import Routing from '@publicFolder/bundles/fosjsrouting/js/router.min.js';

import Formulaire from "@commonFunctions/formulaire";
import { Card } from "@shadcnComponents/ui/card";
import { Button } from "@tailwindComponents/Elements/Button";
import { LoaderElements } from "@tailwindComponents/Elements/Loader";

import { ConfirmDialog } from "@userPages/Invest/ConfirmDialog";
import { DividendsCard } from "@userPages/Invest/Transactions/DividendsCard";
import { eur, dateFr, todayISO } from "@userPages/Invest/lib/format";

const URL_LIST = 'intern_api_invest_transactions_list';
const URL_SAVE = 'intern_api_invest_transaction_save';
const URL_DELETE = 'intern_api_invest_transaction_delete';

const INPUT_CLASS = "bg-background border rounded-md px-2.5 py-1.5 text-sm";
const qty = (v) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 8 }).format(v);
const gainClass = (v) => v > 0 ? 'text-[var(--status-good)]' : v < 0 ? 'text-[var(--status-critical)]' : '';
// PEA / assurance-vie: a sale is not taxed as such, so the gain below is informative only.
const TAX_SHELTERED = ['Pea', 'Av'];

export function TransactionsTab ({ tracking, onSaveLine }) {
	const lines = tracking.enveloppes.flatMap(e => e.lines.map(l => ({ ...l, enveloppeId: e.id, enveloppeName: e.name })));

	const [data, setData] = useState(null);
	const [form, setForm] = useState({ lineId: '', date: todayISO(), side: 'BUY', quantity: '', price: '', fees: '' });
	const [saving, setSaving] = useState(false);
	const [toDelete, setToDelete] = useState(null);

	const load = useCallback(() => axios.get(Routing.generate(URL_LIST)).then(r => setData(r.data)), []);
	useEffect(() => { load(); }, [load]);

	const set = (key) => (e) => setForm(prev => ({ ...prev, [key]: e.target.value }));
	const num = (v) => parseFloat(String(v).replace(',', '.'));

	const submit = () => {
		if (saving) return;
		if (!form.lineId || !(num(form.quantity) > 0) || Number.isNaN(num(form.price))) {
			Formulaire.displayErrors(null, { response: { data: { message: 'Ligne, quantité et prix sont requis.' } } });
			return;
		}
		setSaving(true);
		axios.post(Routing.generate(URL_SAVE), {
			lineId: form.lineId, date: form.date, side: form.side,
			quantity: num(form.quantity), price: num(form.price), fees: num(form.fees) || 0,
		})
			.then(() => { setForm(prev => ({ ...prev, quantity: '', price: '', fees: '' })); return load(); })
			.catch((error) => Formulaire.displayErrors(null, error))
			.then(() => setSaving(false))
		;
	};

	const remove = (t) => axios.delete(Routing.generate(URL_DELETE, { id: t.id })).then(load).catch((error) => Formulaire.displayErrors(null, error));

	if (!data) return <LoaderElements text="Chargement des transactions" />;

	const sales = data.positions.flatMap(p => p.sales.map(s => ({ ...s, line: p.line, sheltered: TAX_SHELTERED.includes(p.enveloppeType) })));
	const totalRealized = data.positions.reduce((sum, p) => sum + p.realized, 0);

	return <div className="flex flex-col gap-5">
		<Card className="p-5">
			<h2 className="text-sm font-semibold mb-3">Ajouter une transaction</h2>
			{lines.length === 0
				? <p className="text-sm text-muted-foreground">Créez d'abord une ligne dans l'onglet Positions.</p>
				: <div className="flex gap-2 flex-wrap items-end">
					<select value={form.lineId} onChange={set('lineId')} className={`${INPUT_CLASS} min-w-[200px]`} aria-label="Ligne">
						<option value="">Ligne…</option>
						{tracking.enveloppes.map(e => <optgroup key={e.id} label={e.name}>
							{e.lines.map(l => <option key={l.id} value={l.id}>{l.name}</option>)}
						</optgroup>)}
					</select>
					<input type="date" value={form.date} onChange={set('date')} className={INPUT_CLASS} aria-label="Date" />
					<select value={form.side} onChange={set('side')} className={INPUT_CLASS} aria-label="Sens">
						<option value="BUY">Achat</option>
						<option value="SELL">Vente</option>
					</select>
					<input type="text" inputMode="decimal" placeholder="Quantité" value={form.quantity} onChange={set('quantity')} className={`${INPUT_CLASS} w-[110px]`} />
					<input type="text" inputMode="decimal" placeholder="Prix unitaire (€)" value={form.price} onChange={set('price')} className={`${INPUT_CLASS} w-[140px]`} />
					<input type="text" inputMode="decimal" placeholder="Frais (€)" value={form.fees} onChange={set('fees')} className={`${INPUT_CLASS} w-[100px]`} />
					<Button type="blue" pa="py-1.5 px-4" onClick={submit}>Ajouter</Button>
				</div>
			}
		</Card>

		<Card className="p-5">
			<h2 className="text-sm font-semibold mb-3">Positions détenues <span className="font-normal text-muted-foreground">(prix de revient moyen pondéré)</span></h2>
			{data.positions.length === 0
				? <p className="text-sm text-muted-foreground">Aucune transaction pour l'instant.</p>
				: <div className="overflow-x-auto"><table className="w-full text-sm">
					<thead><tr className="bg-muted/50 text-[11px] uppercase text-muted-foreground text-left">
						<th className="px-2 py-1.5">Ligne</th><th className="px-2 py-1.5 text-right">Quantité</th>
						<th className="px-2 py-1.5 text-right">PRU</th><th className="px-2 py-1.5 text-right">Gain réalisé</th>
					</tr></thead>
					<tbody>
						{data.positions.map(p => <React.Fragment key={p.lineId}>
							<tr className="border-b">
								<td className="px-2 py-1.5">{p.line} <span className="text-xs text-muted-foreground">{p.enveloppe}</span></td>
								<td className="px-2 py-1.5 text-right tabular-nums">{qty(p.held)}</td>
								<td className="px-2 py-1.5 text-right tabular-nums">{p.avgCost === null ? '—' : eur(p.avgCost)}</td>
								<td className={`px-2 py-1.5 text-right tabular-nums ${gainClass(p.realized)}`}>{eur(p.realized)}</td>
							</tr>
							{p.warnings.map((w, i) => <tr key={i}><td colSpan={4} className="px-2 pb-1.5 text-xs text-[var(--status-critical)]">{w}</td></tr>)}
						</React.Fragment>)}
					</tbody>
				</table></div>
			}
		</Card>

		{sales.length > 0 && <Card className="p-5">
			<div className="flex items-baseline justify-between mb-3">
				<h2 className="text-sm font-semibold">Gains réalisés</h2>
				<span className={`text-sm font-semibold tabular-nums ${gainClass(totalRealized)}`}>{eur(totalRealized)}</span>
			</div>
			<div className="overflow-x-auto"><table className="w-full text-sm">
				<thead><tr className="bg-muted/50 text-[11px] uppercase text-muted-foreground text-left">
					<th className="px-2 py-1.5">Date</th><th className="px-2 py-1.5">Ligne</th><th className="px-2 py-1.5 text-right">Quantité</th>
					<th className="px-2 py-1.5 text-right">Produit net</th><th className="px-2 py-1.5 text-right">Coût</th><th className="px-2 py-1.5 text-right">Gain</th>
				</tr></thead>
				<tbody>
					{sales.map((s, i) => <tr key={i} className="border-b">
						<td className="px-2 py-1.5">{dateFr(s.date)}</td>
						<td className="px-2 py-1.5">{s.line}{s.sheltered && <span className="ml-1 text-xs text-muted-foreground" title="PEA / assurance-vie : pas d'imposition à la vente">(info)</span>}</td>
						<td className="px-2 py-1.5 text-right tabular-nums">{qty(s.quantity)}</td>
						<td className="px-2 py-1.5 text-right tabular-nums">{eur(s.proceeds)}</td>
						<td className="px-2 py-1.5 text-right tabular-nums">{eur(s.basis)}</td>
						<td className={`px-2 py-1.5 text-right tabular-nums ${gainClass(s.gain)}`}>{eur(s.gain)}</td>
					</tr>)}
				</tbody>
			</table></div>
		</Card>}

		<DividendsCard lines={lines} positions={data.positions} onSaveLine={onSaveLine} />

		{data.transactions.length > 0 && <Card className="p-5">
			<h2 className="text-sm font-semibold mb-3">Historique</h2>
			<div className="overflow-x-auto"><table className="w-full text-sm">
				<tbody>
					{data.transactions.map(t => <tr key={t.id} className="border-b">
						<td className="px-2 py-1.5">{dateFr(t.date)}</td>
						<td className="px-2 py-1.5">{t.line}</td>
						<td className="px-2 py-1.5">{t.side === 'BUY' ? 'Achat' : 'Vente'}</td>
						<td className="px-2 py-1.5 text-right tabular-nums">{qty(t.quantity)} × {eur(t.unitPrice)}</td>
						<td className="px-2 py-1.5 text-right tabular-nums text-muted-foreground">{t.fees > 0 ? `frais ${eur(t.fees)}` : ''}</td>
						<td className="px-2 py-1.5 text-right"><button type="button" className="icon-trash text-muted-foreground hover:text-[var(--status-critical)]" aria-label="Supprimer" onClick={() => setToDelete(t)} /></td>
					</tr>)}
				</tbody>
			</table></div>
		</Card>}

		<ConfirmDialog open={!!toDelete} onOpenChange={(open) => { if (!open) setToDelete(null); }}
					   title="Supprimer cette transaction" description="Le prix de revient et les gains réalisés seront recalculés." onConfirm={() => remove(toDelete)} />
	</div>;
}
