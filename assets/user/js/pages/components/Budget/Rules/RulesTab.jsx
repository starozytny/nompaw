import React, { useEffect, useState } from 'react';

import axios from "axios";
import Routing from '@publicFolder/bundles/fosjsrouting/js/router.min.js';

import { Pencil, Trash2 } from 'lucide-react';

import Formulaire from "@commonFunctions/formulaire";

import { Button } from "@tailwindComponents/Elements/Button";
import { LoaderElements } from "@tailwindComponents/Elements/Loader";
import { Card, CardHeader, CardTitle, CardContent } from "@shadcnComponents/ui/card";
import { Button as ButtonIconGhost } from "@shadcnComponents/ui/button";
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription, DialogFooter } from "@shadcnComponents/ui/dialog";

import { RuleSheet } from "@userPages/Budget/Rules/RuleSheet";

const URL_LIST = "intern_api_budget_rules_list";
const URL_DELETE = "intern_api_budget_rules_delete";
const URL_CATEGORIES = "intern_api_budget_categories_list";

export function RulesTab () {
	const [loading, setLoading] = useState(true);
	const [rules, setRules] = useState([]);
	const [categories, setCategories] = useState([]);
	const [element, setElement] = useState(null);
	const [sheetOpen, setSheetOpen] = useState(false);
	const [toDelete, setToDelete] = useState(null);
	const [load, setLoad] = useState(false);

	const fetchData = () => Promise.all([
		axios.get(Routing.generate(URL_LIST)),
		axios.get(Routing.generate(URL_CATEGORIES)),
	]).then(([r, c]) => { setRules(r.data); setCategories(c.data); setLoading(false); });

	useEffect(() => { fetchData(); }, []);

	const handleDelete = () => {
		if (load || !toDelete) return;
		setLoad(true);
		axios({ method: "DELETE", url: Routing.generate(URL_DELETE, { id: toDelete.id }) })
			.then(() => fetchData())
			.then(() => setToDelete(null))
			.catch((error) => Formulaire.displayErrors(null, error))
			.then(() => setLoad(false))
		;
	}

	return <Card>
		<CardHeader className="flex flex-row items-center justify-between gap-3 space-y-0 pb-3">
			<CardTitle className="text-sm">Règles de catégorisation <span className="font-normal text-muted-foreground">({rules.length})</span></CardTitle>
			<Button type="blue" onClick={() => { setElement(null); setSheetOpen(true); }}>
				<span className="icon-add mr-1"></span>Ajouter
			</Button>
		</CardHeader>
		<CardContent className="p-0">
			<p className="px-4 pb-3 text-xs text-muted-foreground">
				Une nouvelle opération dont l'intitulé contient ces mots reçoit automatiquement la catégorie. Les opérations déjà catégorisées ne sont jamais modifiées.
			</p>
			{loading
				? <div className="p-6"><LoaderElements /></div>
				: rules.length === 0
					? <div className="px-4 py-8 text-center text-sm text-muted-foreground">Aucune règle pour l'instant.</div>
					: rules.map(rule => (
						<div key={rule.id} className="flex items-center gap-3 border-t px-4 py-2.5 hover:bg-accent/50">
							<div className="flex min-w-0 flex-1 flex-wrap items-center gap-1.5">
								{rule.keywords.map(k => <span key={k} className="rounded-full border bg-muted px-2 py-0.5 text-xs">{k}</span>)}
								<span className="text-xs text-muted-foreground">{rule.matchAll ? "(tous)" : "(au moins un)"}</span>
							</div>
							<span className="text-xs text-muted-foreground">→</span>
							<span className="text-sm font-medium truncate">{rule.category.name}</span>
							<ButtonIconGhost variant="ghost" size="icon" className="h-8 w-8 text-muted-foreground" aria-label="Modifier"
											 onClick={() => { setElement(rule); setSheetOpen(true); }}><Pencil className="h-4 w-4" /></ButtonIconGhost>
							<ButtonIconGhost variant="ghost" size="icon" className="h-8 w-8 text-[var(--status-critical)]" aria-label="Supprimer"
											 onClick={() => setToDelete(rule)}><Trash2 className="h-4 w-4" /></ButtonIconGhost>
						</div>
					))
			}
		</CardContent>

		<RuleSheet open={sheetOpen} onOpenChange={setSheetOpen} rule={element} categories={categories} onSaved={fetchData} />

		<Dialog open={!!toDelete} onOpenChange={(open) => { if (!open) setToDelete(null); }}>
			<DialogContent>
				<DialogHeader>
					<DialogTitle>Supprimer cette règle</DialogTitle>
					<DialogDescription>Les opérations déjà catégorisées par cette règle gardent leur catégorie.</DialogDescription>
				</DialogHeader>
				<DialogFooter>
					<Button type="default" onClick={() => setToDelete(null)}>Annuler</Button>
					<Button type="red" onClick={handleDelete} iconLeft={load ? "chart-3" : ""}>Confirmer la suppression</Button>
				</DialogFooter>
			</DialogContent>
		</Dialog>
	</Card>;
}
