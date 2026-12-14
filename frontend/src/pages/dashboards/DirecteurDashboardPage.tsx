import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { directeurService, SyntheseDirecteurResponse } from '../../services/directeurService';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { useToast } from '../../components/ui/Toast';
import { formatFCFA, formatDate } from '../../utils/formatters';
import {
  Users,
  GraduationCap,
  CalendarCheck,
  CreditCard,
  FileText,
  Download,
  RefreshCw,
  FileSpreadsheet,
  AlertTriangle,
  TrendingUp,
} from 'lucide-react';
import {
  ResponsiveContainer,
  BarChart,
  Bar,
  XAxis,
  YAxis,
  Tooltip,
  CartesianGrid,
  PieChart,
  Pie,
  Cell,
  LineChart,
  Line,
} from 'recharts';

export const DirecteurDashboardPage: React.FC = () => {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [exportingSection, setExportingSection] = useState<string | null>(null);
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();

  const { data, isLoading, isError, refetch } = useQuery<SyntheseDirecteurResponse>({
    queryKey: ['dashboard-directeur'],
    queryFn: () => directeurService.getSynthese(false),
  });

  const handleRefresh = async () => {
    setIsRefreshing(true);
    try {
      const refreshed = await directeurService.getSynthese(true);
      queryClient.setQueryData(['dashboard-directeur'], refreshed);
      success('Données décisionnelles recalculées avec succès.');
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'actualisation.');
    } finally {
      setIsRefreshing(false);
    }
  };

  const handleExportPdf = async () => {
    setExportingSection('pdf');
    try {
      await directeurService.exportPdf();
      success('Rapport de synthèse PDF téléchargé.');
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'export PDF.');
    } finally {
      setExportingSection(null);
    }
  };

  const handleExportCsv = async (section: 'effectifs' | 'academique' | 'assiduite' | 'finances') => {
    setExportingSection(section);
    try {
      await directeurService.exportCsv(section);
      success(`Export CSV (${section}) téléchargé.`);
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'export CSV.');
    } finally {
      setExportingSection(null);
    }
  };

  if (isLoading) {
    return (
      <div className="py-20 flex justify-center items-center">
        <Spinner size="lg" label="Chargement des indicateurs décisionnels..." />
      </div>
    );
  }

  if (isError || !data?.data) {
    return (
      <ErrorState
        title="Impossible de charger le tableau de bord"
        message="Une erreur est survenue lors de la récupération des données de gestion."
        onRetry={() => refetch()}
      />
    );
  }

  const { effectifs, academique, assiduite, finances, bulletins } = data.data;

  // Données graphiques
  const sexePieData = [
    { name: 'Garçons', value: effectifs.par_sexe.masculin, color: '#3b82f6' },
    { name: 'Filles', value: effectifs.par_sexe.feminin, color: '#ec4899' },
  ];

  const niveauBarData = effectifs.par_niveau.map((n) => ({
    name: n.libelle,
    effectif: n.total,
  }));

  const encaissementsLineData = finances.encaissements_30_derniers_jours.map((p) => ({
    date: p.date.substring(5), // MM-DD
    montant: p.montant,
  }));

  const classeMoyenneData = academique.par_classe.map((c) => ({
    classe: c.libelle,
    moyenne: c.moyenne_generale !== null ? Number(c.moyenne_generale) : 0,
    reussite: c.taux_reussite !== null ? Number(c.taux_reussite) : 0,
  }));

  return (
    <div className="space-y-6 animate-in fade-in">
      {/* En-tête avec métadonnées et actions d'export */}
      <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <div>
          <div className="flex items-center gap-2.5">
            <h2 className="text-xl font-bold text-slate-900 tracking-tight">Tableau de Bord Directeur</h2>
            <Badge variant="success">Direction</Badge>
          </div>
          <p className="text-xs text-slate-500 mt-1">
            Données générées le{' '}
            <span className="font-semibold text-slate-700">
              {data.meta?.genere_le ? formatDate(data.meta.genere_le) : 'aujourd\'hui'}
            </span>
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2">
          <Button
            variant="outline"
            size="sm"
            onClick={handleRefresh}
            isLoading={isRefreshing}
          >
            <RefreshCw className="w-3.5 h-3.5" />
            Actualiser
          </Button>

          <Button
            variant="outline"
            size="sm"
            onClick={handleExportPdf}
            isLoading={exportingSection === 'pdf'}
          >
            <Download className="w-3.5 h-3.5 text-primary-600" />
            Export PDF A4
          </Button>

          {/* Menus CSV */}
          <div className="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 shadow-xs">
            <button
              onClick={() => handleExportCsv('effectifs')}
              disabled={!!exportingSection}
              className="px-2.5 py-1 text-xs font-medium text-slate-600 hover:text-primary-700 hover:bg-slate-50 rounded"
              title="Exporter les effectifs en CSV"
            >
              CSV Effectifs
            </button>
            <button
              onClick={() => handleExportCsv('academique')}
              disabled={!!exportingSection}
              className="px-2.5 py-1 text-xs font-medium text-slate-600 hover:text-primary-700 hover:bg-slate-50 rounded"
              title="Exporter l'académique en CSV"
            >
              CSV Académique
            </button>
            <button
              onClick={() => handleExportCsv('assiduite')}
              disabled={!!exportingSection}
              className="px-2.5 py-1 text-xs font-medium text-slate-600 hover:text-primary-700 hover:bg-slate-50 rounded"
              title="Exporter l'assiduité en CSV"
            >
              CSV Assiduité
            </button>
            <button
              onClick={() => handleExportCsv('finances')}
              disabled={!!exportingSection}
              className="px-2.5 py-1 text-xs font-medium text-slate-600 hover:text-primary-700 hover:bg-slate-50 rounded"
              title="Exporter les finances en CSV"
            >
              CSV Finances
            </button>
          </div>
        </div>
      </div>

      {/* Cartes KPI Principales */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {/* KPI 1 : Effectifs */}
        <Card>
          <div className="flex items-center justify-between">
            <div>
              <p className="text-xs font-medium text-slate-500">Inscrits Actifs</p>
              <p className="text-2xl font-extrabold text-slate-900 mt-1">{effectifs.total_actifs}</p>
              <div className="flex items-center gap-2 mt-2 text-[11px] text-slate-500">
                <span>{effectifs.par_sexe.masculin} Garçons</span>
                <span>&bull;</span>
                <span>{effectifs.par_sexe.feminin} Filles</span>
              </div>
            </div>
            <div className="p-3 bg-blue-50 text-blue-700 rounded-2xl">
              <Users className="w-6 h-6" />
            </div>
          </div>
        </Card>

        {/* KPI 2 : Académique */}
        <Card>
          <div className="flex items-center justify-between">
            <div>
              <p className="text-xs font-medium text-slate-500">Moyenne Établissement</p>
              <p className="text-2xl font-extrabold text-slate-900 mt-1">
                {academique.moyenne_generale_etablissement !== null
                  ? `${academique.moyenne_generale_etablissement} / 20`
                  : 'N/A'}
              </p>
              <p className="text-[11px] text-slate-500 mt-2">
                Taux de réussite :{' '}
                <span className="font-semibold text-slate-700">
                  {academique.taux_reussite_global !== null ? `${academique.taux_reussite_global} %` : 'N/A'}
                </span>
              </p>
            </div>
            <div className="p-3 bg-emerald-50 text-emerald-700 rounded-2xl">
              <GraduationCap className="w-6 h-6" />
            </div>
          </div>
        </Card>

        {/* KPI 3 : Assiduité */}
        <Card>
          <div className="flex items-center justify-between">
            <div>
              <p className="text-xs font-medium text-slate-500">Absentéisme Non Justifié</p>
              <p className="text-2xl font-extrabold text-slate-900 mt-1">
                {assiduite.taux_absenteisme !== null ? `${assiduite.taux_absenteisme} %` : '0 %'}
              </p>
              <p className="text-[11px] text-slate-500 mt-2">
                {assiduite.total_absences_non_justifiees} sur {assiduite.total_absences} absences
              </p>
            </div>
            <div className="p-3 bg-amber-50 text-amber-700 rounded-2xl">
              <CalendarCheck className="w-6 h-6" />
            </div>
          </div>
        </Card>

        {/* KPI 4 : Finances */}
        <Card>
          <div className="flex items-center justify-between">
            <div>
              <p className="text-xs font-medium text-slate-500">Recouvrement</p>
              <p className="text-2xl font-extrabold text-slate-900 mt-1">
                {finances.taux_recouvrement} %
              </p>
              <p className="text-[11px] text-slate-500 mt-2 truncate">
                Reste : <span className="font-semibold text-red-600">{formatFCFA(finances.reste_a_recouvrer)}</span>
              </p>
            </div>
            <div className="p-3 bg-purple-50 text-purple-700 rounded-2xl">
              <CreditCard className="w-6 h-6" />
            </div>
          </div>
        </Card>
      </div>

      {/* Graphiques Recharts : Rangée 1 */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Répartition par niveau */}
        <Card title="Effectifs par Niveau" className="lg:col-span-2">
          <div className="h-64 w-full">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={niveauBarData} margin={{ top: 10, right: 10, left: -20, bottom: 0 }}>
                <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#f1f5f9" />
                <XAxis dataKey="name" tick={{ fontSize: 12, fill: '#64748b' }} axisLine={false} tickLine={false} />
                <YAxis tick={{ fontSize: 12, fill: '#64748b' }} axisLine={false} tickLine={false} allowDecimals={false} />
                <Tooltip
                  formatter={(val: any) => [`${val} élèves`, 'Effectif']}
                  contentStyle={{ backgroundColor: '#fff', borderRadius: '8px', border: '1px solid #e2e8f0', fontSize: '12px' }}
                />
                <Bar dataKey="effectif" fill="#15803d" radius={[6, 6, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </Card>

        {/* Répartition Garçons / Filles */}
        <Card title="Répartition par Sexe">
          <div className="h-64 w-full flex flex-col items-center justify-center">
            <ResponsiveContainer width="100%" height={180}>
              <PieChart>
                <Pie
                  data={sexePieData}
                  cx="50%"
                  cy="50%"
                  innerRadius={50}
                  outerRadius={75}
                  paddingAngle={4}
                  dataKey="value"
                >
                  {sexePieData.map((entry, index) => (
                    <Cell key={`cell-${index}`} fill={entry.color} />
                  ))}
                </Pie>
                <Tooltip
                  formatter={(val: any) => [`${val} élèves`, 'Total']}
                  contentStyle={{ backgroundColor: '#fff', borderRadius: '8px', border: '1px solid #e2e8f0', fontSize: '12px' }}
                />
              </PieChart>
            </ResponsiveContainer>
            <div className="flex items-center justify-center gap-6 text-xs text-slate-600 mt-2">
              <div className="flex items-center gap-2">
                <span className="w-3 h-3 rounded-full bg-blue-500" />
                <span>Garçons ({effectifs.par_sexe.masculin})</span>
              </div>
              <div className="flex items-center gap-2">
                <span className="w-3 h-3 rounded-full bg-pink-500" />
                <span>Filles ({effectifs.par_sexe.feminin})</span>
              </div>
            </div>
          </div>
        </Card>
      </div>

      {/* Graphiques Recharts : Rangée 2 (Finances et Académique) */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Encaissements 30 jours */}
        <Card
          title="Encaissements des 30 derniers jours"
          subtitle={`Total encaissé global : ${formatFCFA(finances.total_encaisse)}`}
        >
          <div className="h-64 w-full">
            {encaissementsLineData.length === 0 ? (
              <div className="h-full flex items-center justify-center text-xs text-slate-400">
                Aucun encaissement sur cette période
              </div>
            ) : (
              <ResponsiveContainer width="100%" height="100%">
                <LineChart data={encaissementsLineData} margin={{ top: 10, right: 10, left: 10, bottom: 0 }}>
                  <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#f1f5f9" />
                  <XAxis dataKey="date" tick={{ fontSize: 11, fill: '#64748b' }} axisLine={false} tickLine={false} />
                  <YAxis tick={{ fontSize: 11, fill: '#64748b' }} axisLine={false} tickLine={false} tickFormatter={(v) => `${v / 1000}k`} />
                  <Tooltip
                    formatter={(val: any) => [formatFCFA(val), 'Encaissé']}
                    contentStyle={{ backgroundColor: '#fff', borderRadius: '8px', border: '1px solid #e2e8f0', fontSize: '12px' }}
                  />
                  <Line type="monotone" dataKey="montant" stroke="#8b5cf6" strokeWidth={2.5} dot={{ r: 3 }} activeDot={{ r: 5 }} />
                </LineChart>
              </ResponsiveContainer>
            )}
          </div>
        </Card>

        {/* Moyennes par classe */}
        <Card title="Performance par Classe" subtitle="Moyenne générale et taux de réussite">
          <div className="h-64 w-full">
            {classeMoyenneData.length === 0 ? (
              <div className="h-full flex items-center justify-center text-xs text-slate-400">
                Aucune note enregistrée
              </div>
            ) : (
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={classeMoyenneData} margin={{ top: 10, right: 10, left: -20, bottom: 0 }}>
                  <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#f1f5f9" />
                  <XAxis dataKey="classe" tick={{ fontSize: 11, fill: '#64748b' }} axisLine={false} tickLine={false} />
                  <YAxis domain={[0, 20]} tick={{ fontSize: 11, fill: '#64748b' }} axisLine={false} tickLine={false} />
                  <Tooltip
                    formatter={(val: any, name: any) => [
                      name === 'moyenne' ? `${val} / 20` : `${val} %`,
                      name === 'moyenne' ? 'Moyenne Générale' : 'Taux de Réussite',
                    ]}
                    contentStyle={{ backgroundColor: '#fff', borderRadius: '8px', border: '1px solid #e2e8f0', fontSize: '12px' }}
                  />
                  <Bar dataKey="moyenne" fill="#0284c7" radius={[4, 4, 0, 0]} />
                </BarChart>
              </ResponsiveContainer>
            )}
          </div>
        </Card>
      </div>

      {/* Suivi des bulletins et impayés */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        <Card title="Avancement des Bulletins">
          <div className="space-y-4">
            <div className="flex items-center justify-between text-xs">
              <span className="text-slate-500 font-medium">Taux global de publication</span>
              <span className="font-bold text-slate-800">{bulletins.taux_publication ?? 0} %</span>
            </div>
            <div className="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
              <div
                className="h-full bg-emerald-600 rounded-full transition-all duration-500"
                style={{ width: `${bulletins.taux_publication ?? 0}%` }}
              />
            </div>
            <div className="grid grid-cols-3 gap-2 pt-2 text-center text-xs">
              <div className="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                <span className="text-[11px] text-slate-400 block">Brouillons</span>
                <span className="font-bold text-slate-700 text-sm">{bulletins.total_brouillon}</span>
              </div>
              <div className="p-2.5 rounded-xl bg-blue-50 border border-blue-100">
                <span className="text-[11px] text-blue-500 block">Validés</span>
                <span className="font-bold text-blue-700 text-sm">{bulletins.total_valide}</span>
              </div>
              <div className="p-2.5 rounded-xl bg-emerald-50 border border-emerald-100">
                <span className="text-[11px] text-emerald-500 block">Publiés</span>
                <span className="font-bold text-emerald-700 text-sm">{bulletins.total_publie}</span>
              </div>
            </div>
          </div>
        </Card>

        <Card title="Alertes Impayés & Retards">
          <div className="space-y-3">
            <div className="p-3.5 rounded-xl bg-amber-50 border border-amber-200/80 flex items-start gap-3">
              <AlertTriangle className="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" />
              <div>
                <p className="text-xs font-bold text-amber-900">
                  {finances.eleves_en_impaye_count} élève(s) avec échéances en retard
                </p>
                <p className="text-[11px] text-amber-700 mt-0.5">
                  Montant total à recouvrer : {formatFCFA(finances.reste_a_recouvrer)}
                </p>
              </div>
            </div>

            <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start gap-3">
              <CalendarCheck className="w-5 h-5 text-slate-500 flex-shrink-0 mt-0.5" />
              <div>
                <p className="text-xs font-bold text-slate-800">
                  {assiduite.eleves_seuil_franchi_count} élève(s) ont dépassé le seuil d'absences
                </p>
                <p className="text-[11px] text-slate-500 mt-0.5">
                  Seuil paramétré : {assiduite.seuil_etablissement} absences non justifiées
                </p>
              </div>
            </div>
          </div>
        </Card>
      </div>
    </div>
  );
};
