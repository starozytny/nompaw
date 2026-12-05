import React, { useEffect, useState } from 'react';

import axios from "axios";
import Routing from '@publicFolder/bundles/fosjsrouting/js/router.min.js';

import Sanitaze from "@commonFunctions/sanitaze";
import Formulaire from "@commonFunctions/formulaire";

import { Button } from "@tailwindComponents/Elements/Button";
import { Sheet, SheetContent, SheetHeader, SheetTitle } from "@shadcnComponents/ui/sheet";
import { cn } from "@shadcnComponents/lib/utils";

const URL_CREATE = "intern_api_budget_rules_create";
const URL_UPDATE = "intern_api_budget_rules_update";
const URL_PREVIEW = "intern_api_budget_rules_preview";

const TYPE_LABELS = ['Dépenses', 'Revenus', 'Économies'];
const MONTHS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

const wordsOf = (text) => [...new Set(text.split(/[^\p{L}\p{N}]+/u).filter(w => w.length >= 2))];

/**
 * Create / edit a categorisation rule: pick words of a sample label, choose the category,
 * see which uncategorised items it would catch and tick the ones to categorise right away.
 */
export function RuleSheet ({ open, onOpenChange, rule, categories, initialLabel = "", onSaved }) {
	const [categoryId, setCategoryId] = useState("");
	const [sample, setSample] = useState("");
	const [keywords, setKeywords] = useState([]);
	const [matchAll, setMatchAll] = useState(true);
	const [items, setItems] = useState(null);
	const [checked, setChecked] = useState({});
	const [saving, setSaving] = useState(false);

	useEffect(() => {
		if (!open) return;
		setCategoryId(rule ? String(rule.category.id) : "");
		setKeywords(rule ? rule.keywords : []);
		setSample(rule ? rule.keywords.join(" ") : initialLabel);
		setMatchAll(rule ? rule.matchAll : true);
		setItems(null);
	}, [open, rule, initialLabel]);

	// Live preview, debounced; `stale` drops answers that arrive after a newer request.
	useEffect(() => {
		if (!open || !categoryId || keywords.length === 0) { setItems(null); return; }
		let stale = false;
		const timer = setTimeout(() => {
			axios.post(Routing.generate(URL_PREVIEW), { category: categoryId, keywords, matchAll }).then((r) => {
				if (stale) return;
				setItems(r.data);
				setChecked(Object.fromEntries(r.data.map(i => [i.id, true])));
			}).catch(() => { if (!stale) setItems(null); });
		}, 300);
		return () => { stale = true; clearTimeout(timer); };
	}, [open, categoryId, keywords, matchAll]);

	const toggleWord = (word) => setKeywords(prev =>
		prev.some(k => k.toLowerCase() === word.toLowerCase()) ? prev.filter(k => k.toLowerCase() !== word.toLowerCase()) : [...prev, word]
	);

	const handleSubmit = () => {
		if (saving || !categoryId || keywords.length === 0) return;
		setSaving(true);
		const applyItemIds = (items || []).filter(i => checked[i.id]).map(i => i.id);
		axios({
			method: rule ? "PUT" : "POST",
			url: rule ? Routing.generate(URL_UPDATE, { id: rule.id }) : Routing.generate(URL_CREATE),
			data: { category: categoryId, keywords, matchAll, applyItemIds },
		})
			.then(() => { onSaved(); onOpenChange(false); })
			.catch((error) => Formulaire.displayErrors(null, error))
			.then(() => setSaving(false))
		;
	}

	const nChecked = (items || []).filter(i => checked[i.id]).length;

	return <Sheet open={open} onOpenChange={onOpenChange}>
		<SheetContent className="flex flex-col p-0 sm:max-w-lg">
			<SheetHeader>
				<SheetTitle>{rule ? "Modifier la règle" : "Créer une règle"}</SheetTitle>
			</SheetHeader>

			<div className="flex-1 overflow-y-auto px-6 py-5 flex flex-col gap-5">
				<div className="flex flex-col gap-1.5">
					<label className="text-sm font-medium" htmlFor="rule-category">Catégorie à appliquer</label>
					<select id="rule-category" value={categoryId} onChange={e => setCategoryId(e.target.value)}
							className="h-9 w-full rounded-md border bg-background px-3 text-sm">
						<option value="">Choisir…</option>
						{TYPE_LABELS.map((label, type) => (
							<optgroup key={type} label={label}>
								{categories.filter(c => c.type === type).sort((a, b) => a.name.localeCompare(b.name)).map(c => (
									<option key={c.id} value={c.id}>{c.name}</option>
								))}
							</optgroup>
						))}
					</select>
				</div>

				<div className="flex flex-col gap-1.5">
					<label className="text-sm font-medium" htmlFor="rule-sample">Libellé d'exemple</label>
					<input id="rule-sample" value={sample} onChange={e => setSample(e.target.value)} placeholder="Ex: CARREFOUR MARKET PARIS"
						   className="h-9 w-full rounded-md border bg-background px-3 text-sm" />
					<div className="mt-1 flex flex-wrap gap-1.5">
						{wordsOf(sample).map(word => {
							const on = keywords.some(k => k.toLowerCase() === word.toLowerCase());
							return <button key={word} type="button" onClick={() => toggleWord(word)} aria-pressed={on}
										   className={cn("rounded-full border px-2.5 py-0.5 text-xs", on ? "border-primary bg-primary text-primary-foreground" : "bg-background hover:bg-accent")}>
								{word}
							</button>
						})}
						{wordsOf(sample).length === 0 && <span className="text-xs text-muted-foreground">Saisissez un libellé, puis cliquez sur les mots qui identifient l'opération.</span>}
					</div>
				</div>

				<div className="flex flex-col gap-1.5">
					<span className="text-sm font-medium">Correspondance</span>
					<div className="flex gap-2">
						{[[true, "Tous les mots"], [false, "Au moins un mot"]].map(([value, label]) => (
							<button key={label} type="button" onClick={() => setMatchAll(value)} aria-pressed={matchAll === value}
									className={cn("rounded-md border px-3 py-1.5 text-xs", matchAll === value ? "border-primary bg-primary/10 font-medium" : "bg-background hover:bg-accent")}>
								{label}
							</button>
						))}
					</div>
				</div>

				{items !== null && (
					<div className="flex flex-col gap-2 rounded-lg border bg-muted/40 p-3">
						<div className="text-sm font-medium">Concerne {items.length} opération{items.length > 1 ? "s" : ""} sans catégorie</div>
						{items.length > 0 && <div className="max-h-64 overflow-y-auto flex flex-col">
							{items.map(i => (
								<label key={i.id} className="flex items-center gap-2 border-b py-1.5 text-xs last:border-b-0">
									<input type="checkbox" checked={!!checked[i.id]} onChange={e => setChecked(prev => ({ ...prev, [i.id]: e.target.checked }))} />
									<span className="flex-1 truncate">{i.name}</span>
									<span className="text-muted-foreground">{MONTHS[i.month - 1]} {i.year}</span>
									<span className="tabular-nums">{Sanitaze.toFormatCurrency(i.price)}</span>
								</label>
							))}
						</div>}
					</div>
				)}
			</div>

			<div className="flex justify-end gap-2 border-t px-6 py-4">
				<Button type="default" onClick={() => onOpenChange(false)}>Annuler</Button>
				<Button type="blue" onClick={handleSubmit} iconLeft={saving ? "chart-3" : ""}>
					{rule ? "Enregistrer" : "Créer la règle"}{nChecked > 0 ? ` et catégoriser ${nChecked}` : ""}
				</Button>
			</div>
		</SheetContent>
	</Sheet>;
}
