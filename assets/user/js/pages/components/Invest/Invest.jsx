import React, { useState } from 'react';

import { RefreshCw } from 'lucide-react';

import { Button } from "@shadcnComponents/ui/button";
import { usePrivacy } from "@commonHooks/privacy";
import { Tabs, TabsList, TabsTrigger, TabsContent } from "@shadcnComponents/ui/tabs";
import { LoaderElements } from "@tailwindComponents/Elements/Loader";

import { useInvestTracking } from "@userPages/Invest/lib/useInvestTracking";
import { DashboardHeader } from "@userPages/Invest/DashboardHeader";

import { PositionsTab } from "@userPages/Invest/Positions/PositionsTab";
import { VersementsTab } from "@userPages/Invest/Versements/VersementsTab";
import { EvolutionTab } from "@userPages/Invest/Evolution/EvolutionTab";
import { BilanTab } from "@userPages/Invest/Bilan/BilanTab";
import { TransactionsTab } from "@userPages/Invest/Transactions/TransactionsTab";
import { SauvegardeTab } from "@userPages/Invest/Sauvegarde/SauvegardeTab";
import { FormationTab } from "@userPages/Invest/Formation/FormationTab";

const TABS = [
	{ value: 'positions', label: 'Positions' },
	{ value: 'versements', label: 'Versements' },
	{ value: 'transactions', label: 'Transactions' },
	{ value: 'evolution', label: 'Évolution' },
	{ value: 'bilan', label: 'Bilan' },
	{ value: 'sauvegarde', label: 'Export' },
	{ value: 'formation', label: 'Formation' },
];

export default function Invest () {
	usePrivacy(); // re-render the page when privacy mode is toggled
	const [activeTab, setActiveTab] = useState('positions');
	const {
		tracking, loading,
		saveEnveloppe, deleteEnveloppe,
		saveLine, deleteLine,
		saveSnapshot, seedInitialData, refreshQuotes,
	} = useInvestTracking();

	const [refreshing, setRefreshing] = useState(false);
	const [quoteMessage, setQuoteMessage] = useState(null);

	const onRefreshQuotes = () => {
		setRefreshing(true);
		refreshQuotes()
			.then(({ updated, skipped }) => setQuoteMessage(
				`${updated.length} ligne(s) mise(s) à jour` + (skipped.length ? ` · ignorée(s) : ${skipped.map(s => `${s.line} (${s.reason})`).join(', ')}` : '')
			))
			.catch(() => setQuoteMessage('Échec de la mise à jour des cours.'))
			.finally(() => setRefreshing(false));
	};

	if (loading) {
		return <LoaderElements text="Chargement des investissements" />;
	}

	return <Tabs value={activeTab} onValueChange={setActiveTab} className="flex flex-col gap-5">
		<div className="flex items-start justify-between gap-3 flex-wrap">
			<div>
				<h1 className="text-lg font-semibold">Investissements</h1>
				<p className="text-sm text-muted-foreground">Positions, versements, valorisation et bilan.</p>
			</div>
			<div className="flex flex-col items-end gap-1">
				<Button variant="outline" size="sm" disabled={refreshing} onClick={onRefreshQuotes}>
					<RefreshCw className={`h-4 w-4 ${refreshing ? 'animate-spin' : ''}`} /> Actualiser les cours
				</Button>
				{quoteMessage && <p className="text-xs text-muted-foreground max-w-xs text-right">{quoteMessage}</p>}
			</div>
		</div>

		<DashboardHeader tracking={tracking} />

		<TabsList className="self-start flex-wrap h-auto">
			{TABS.map(({ value, label }) => <TabsTrigger key={value} value={value}>{label}</TabsTrigger>)}
		</TabsList>

		<TabsContent value="positions">
			<PositionsTab
				tracking={tracking}
				onSaveEnveloppe={saveEnveloppe} onDeleteEnveloppe={deleteEnveloppe}
				onSaveLine={saveLine} onDeleteLine={deleteLine}
				onSaveSnapshot={saveSnapshot} onSeedInitialData={seedInitialData}
			/>
		</TabsContent>

		<TabsContent value="versements"><VersementsTab tracking={tracking} /></TabsContent>
		<TabsContent value="transactions"><TransactionsTab tracking={tracking} onSaveLine={saveLine} /></TabsContent>
		<TabsContent value="evolution"><EvolutionTab tracking={tracking} /></TabsContent>
		<TabsContent value="bilan"><BilanTab tracking={tracking} /></TabsContent>
		<TabsContent value="sauvegarde"><SauvegardeTab tracking={tracking} /></TabsContent>
		<TabsContent value="formation"><FormationTab /></TabsContent>
	</Tabs>
}
