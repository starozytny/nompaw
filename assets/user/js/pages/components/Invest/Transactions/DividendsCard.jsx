import React, { useEffect, useState } from 'react';

import axios from 'axios';
import Routing from '@publicFolder/bundles/fosjsrouting/js/router.min.js';

import { Card } from "@shadcnComponents/ui/card";
import { LoaderElements } from "@tailwindComponents/Elements/Loader";

import { eur, dateFr } from "@userPages/Invest/lib/format";

const URL_DIVIDENDS = 'intern_api_invest_dividends';
const INPUT_CLASS = "bg-background border rounded-md px-2 py-1 text-xs";

/**
 * Forecast of the next 12 months of dividends for the held lines that have a Yahoo ticker, plus the
 * ticker editor (the ISIN cannot be queried on Yahoo). Estimates reuse the last amount and the inferred cadence.
 */
export function DividendsCard ({ lines, positions, onSaveLine }) {
	const [data, setData] = useState(null);
	const [tickers, setTickers] = useState({});

	const held = positions.filter(p => p.held > 0);
	const heldKey = held.map(p => `${p.lineId}:${p.ticker || ''}`).join(',');

	useEffect(() => {
		setData(null);
		axios.get(Routing.generate(URL_DIVIDENDS)).then(r => setData(r.data)).catch(() => setData({ items: [], skipped: [{ line: '', reason: 'Prévision indisponible' }] }));
	}, [heldKey]);

	const saveTicker = (line) => {
		const value = (tickers[line.id] ?? line.ticker ?? '').trim();
		if (value === (line.ticker ?? '')) return;
		// The line endpoint overwrites every field it receives, so send them all back.
		onSaveLine({
			id: line.id, enveloppeId: line.enveloppeId, name: line.name, isin: line.isin, ticker: value,
			targetAllocationPct: line.targetAllocationPct, position: line.position, notes: line.notes,
		});
	};

	const in60 = data ? data.items.filter(i => i.exDate <= new Date(Date.now() + 60 * 864e5).toISOString().slice(0, 10)).reduce((s, i) => s + i.total, 0) : 0;
	const heldLines = lines.filter(l => held.some(p => p.lineId === l.id));

	return <Card className="p-5">
		<div className="flex items-baseline justify-between mb-1">
			<h2 className="text-sm font-semibold">Dividendes à venir</h2>
			{data && data.items.length > 0 && <span className="text-xs text-muted-foreground">60 prochains jours : <b className="text-foreground tabular-nums">{eur(in60)}</b></span>}
		</div>
		<p className="text-xs text-muted-foreground mb-3">Estimation brute à partir de Yahoo Finance (devise EUR uniquement) : dernier montant reconduit selon la cadence observée. Les fonds capitalisants n'en versent pas.</p>

		{heldLines.length > 0 && <div className="flex flex-wrap gap-3 mb-4">
			{heldLines.map(l => <label key={l.id} className="flex items-center gap-1.5 text-xs">
				<span className="text-muted-foreground">{l.name}</span>
				<input type="text" placeholder="Ticker (ex. TTE.PA)" value={tickers[l.id] ?? l.ticker ?? ''} className={`${INPUT_CLASS} w-[130px]`}
					   onChange={e => setTickers(prev => ({ ...prev, [l.id]: e.target.value }))} onBlur={() => saveTicker(l)} />
			</label>)}
		</div>}

		{held.length === 0
			? <p className="text-sm text-muted-foreground">Saisissez des achats pour suivre vos dividendes.</p>
			: !data
				? <LoaderElements text="Interrogation de Yahoo Finance" />
				: <>
					{data.items.length === 0 && <p className="text-sm text-muted-foreground">Aucun dividende prévu sur les 12 prochains mois.</p>}
					{data.items.length > 0 && <table className="w-full text-sm"><tbody>
						{data.items.map((d, i) => <tr key={i} className="border-b">
							<td className="px-2 py-1.5">{dateFr(d.exDate)}</td>
							<td className="px-2 py-1.5">{d.line} <span className="text-xs text-muted-foreground">{d.ticker}</span></td>
							<td className="px-2 py-1.5"><span className={`text-xs rounded-full border px-2 py-0.5 ${d.announced ? 'border-[var(--status-good)]' : 'text-muted-foreground'}`}>{d.announced ? 'Annoncé' : 'Estimé'}</span></td>
							<td className="px-2 py-1.5 text-right tabular-nums">{eur(d.total)}</td>
						</tr>)}
					</tbody></table>}
					{data.skipped.length > 0 && <ul className="mt-3 text-xs text-muted-foreground">
						{data.skipped.map((s, i) => <li key={i}>{s.line} : {s.reason}</li>)}
					</ul>}
				</>
		}
	</Card>;
}
