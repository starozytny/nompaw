import React, { useEffect, useState } from 'react';

import axios from "axios";
import moment from "moment";
import Routing from '@publicFolder/bundles/fosjsrouting/js/router.min.js';

import { ChevronLeft, ChevronRight } from 'lucide-react';

import Sanitaze from "@commonFunctions/sanitaze";

import { LoaderElements } from "@tailwindComponents/Elements/Loader";
import { Card, CardHeader, CardTitle, CardContent } from "@shadcnComponents/ui/card";
import { cn } from "@shadcnComponents/lib/utils";

import { GoalRing } from "@userPages/Budget/Goals/GoalRing";
import { monthStatus, monthName } from "@userPages/Budget/Goals/goals";

const URL_PLANNING = "intern_api_budget_planning_index";

export function GoalsTab () {
	const now = moment();
	const [year, setYear] = useState(now.year());
	const [savings, setSavings] = useState(null);
	const [goalId, setGoalId] = useState(null);
	const [month, setMonth] = useState(now.month());

	useEffect(() => {
		let stale = false;
		setSavings(null);
		axios.get(Routing.generate(URL_PLANNING, { year })).then((r) => {
			if (stale) return;
			if (r.data.year !== year) setYear(r.data.year); // the server clamps to the first budget year
			setSavings(r.data.savingsSummaries.filter(s => s.goal && s.goalDate));
		});
		return () => { stale = true; };
	}, [year]);

	if (savings === null) return <Card><CardContent className="p-6"><LoaderElements /></CardContent></Card>;

	const goal = savings.find(s => s.id === goalId) || savings[0];

	const header = <div className="flex items-center gap-1">
		<button type="button" aria-label="Année précédente" onClick={() => setYear(year - 1)} className="rounded-md p-1.5 hover:bg-accent"><ChevronLeft className="size-4" /></button>
		<span className="w-12 text-center text-sm font-semibold tabular-nums">{year}</span>
		<button type="button" aria-label="Année suivante" onClick={() => setYear(year + 1)} className="rounded-md p-1.5 hover:bg-accent"><ChevronRight className="size-4" /></button>
	</div>;

	if (!goal) return <Card>
		<CardHeader className="flex-row items-center justify-between space-y-0"><CardTitle className="text-sm">Objectifs d'épargne</CardTitle>{header}</CardHeader>
		<CardContent className="px-4 pb-8 text-center text-sm text-muted-foreground">
			Aucun objectif. Dans l'onglet Catégories, renseignez un montant cible et une échéance sur une catégorie d'économie.
		</CardContent>
	</Card>;

	const statuses = Array.from({ length: 12 }, (_, i) => monthStatus(goal, year, i));
	const selected = statuses[month];
	const saved = goal.totalByMonth[11] - goal.usedByMonth[11];

	return <Card>
		<CardHeader className="flex flex-col gap-3 space-y-0 pb-3">
			<div className="flex items-center justify-between gap-3">
				<CardTitle className="text-sm">Objectifs d'épargne</CardTitle>
				{header}
			</div>
			<div className="flex flex-wrap gap-2">
				{savings.map(s => (
					<button key={s.id} type="button" onClick={() => setGoalId(s.id)} aria-pressed={s.id === goal.id}
							className={cn("rounded-full border px-3 py-1 text-xs", s.id === goal.id ? "border-primary bg-primary text-primary-foreground" : "hover:bg-accent")}>
						{s.name}
					</button>
				))}
			</div>
			<p className="text-xs text-muted-foreground">
				Objectif {Sanitaze.toFormatCurrency(goal.goal)} avant le {moment(goal.goalDate).format('DD/MM/YYYY')}
				{" · "}Disponible fin {year} : <b className="text-foreground">{Sanitaze.toFormatCurrency(saved)}</b>
			</p>
		</CardHeader>
		<CardContent className="grid gap-4 lg:grid-cols-[1fr_320px]">
			<div className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
				{statuses.map((st, i) => (
					<button key={i} type="button" onClick={() => setMonth(i)} aria-current={year === now.year() && i === now.month() ? "date" : undefined}
							className={cn("flex flex-col items-center gap-1 rounded-lg border p-3 hover:bg-accent/50", i === month && "border-primary ring-1 ring-primary")}>
						<span className="text-xs font-medium">{monthName(i)}</span>
						<GoalRing ratio={st.ratio} />
						<span className="text-[11px] tabular-nums text-muted-foreground">{st.future ? "à venir" : Sanitaze.toFormatCurrency(st.net)}</span>
					</button>
				))}
			</div>

			<div className="flex flex-col gap-3 rounded-lg border bg-muted/30 p-4 text-sm">
				<div className="font-semibold">{monthName(month)} {year}</div>
				<Row label="Épargné ce mois-ci" value={selected.future ? "–" : Sanitaze.toFormatCurrency(selected.net)} />
				<Row label="Cible du mois" value={Sanitaze.toFormatCurrency(selected.target)} />
				<Row label="Reste à atteindre (début de mois)" value={Sanitaze.toFormatCurrency(selected.remaining)} />
				<Row label="Disponible fin de mois" value={Sanitaze.toFormatCurrency(selected.balanceEnd)} />
				<p className="text-xs text-muted-foreground">
					Cible = reste à atteindre ÷ {selected.monthsLeft} mois jusqu'à l'échéance. Rouge sous 60 %, vert à 100 % ou plus, trait intérieur = dépassement.
				</p>
			</div>
		</CardContent>
	</Card>;
}

function Row ({ label, value }) {
	return <div className="flex items-baseline justify-between gap-3">
		<span className="text-xs text-muted-foreground">{label}</span>
		<span className="font-medium tabular-nums">{value}</span>
	</div>
}
