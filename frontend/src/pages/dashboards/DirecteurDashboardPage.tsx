import React, { useState, useMemo, useEffect } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { directeurService, SyntheseDirecteurResponse } from '../../services/directeurService';
import { adminService } from '../../services/adminService';
import { useOptionalAuth } from '../../context/AuthContext';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { ErrorState } from '../../components/ui/ErrorState';
import { useToast } from '../../components/ui/Toast';
import { OnboardingWizard } from '../../components/directeur/OnboardingWizard';
import {
  HeroBanner,
  FuturisticKpiTile,
  RadialGauge,
  PriorityActionBar,
  PriorityActionItem,
  DashboardSkeleton,
  useChartTheme,
} from '../../components/dashboard/DashboardWidgets';
import { formatFCFA } from '../../utils/formatters';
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
  Layers,
  Activity,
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
  AreaChart,
  Area,
} from 'recharts';

type DashboardTab = 'global' | 'academique' | 'finances' | 'assiduite';

export const DirecteurDashboardPage: React.FC = () => {
  const auth = useOptionalAuth();
  const isAdminSansEtab = Boolean(auth?.user?.role === 'admin' && !auth?.user?.etablissement_id);
  const [etablissementsAdmin, setEtablissementsAdmin] = useState<Array<{ id: number; nom: string }>>([]);
  const [selectedEtabId, setSelectedEtabId] = useState<number | undefined>(undefined);
  const [activeTab, setActiveTab] = useState<DashboardTab>('global');
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [exportingSection, setExportingSection] = useState<string | null>(null);
  const { success, error: toastError } = useToast();
  const queryClient = useQueryClient();
  const chartTheme = useChartTheme();

  useEffect(() => {
    if (!isAdminSansEtab) return;
    let mounted = true;
    adminService
      .getEtablissements(1)
      .then((res) => {
        if (!mounted) return;
        const list = Array.isArray(res?.data) ? res.data : [];
        setEtablissementsAdmin(list.map((e: any) => ({ id: Number(e.id), nom: String(e.nom) })));
        if (list.length > 0 && !selectedEtabId) {
          setSelectedEtabId(Number(list[0].id));
        }
      })
      .catch(() => {});
    return () => {
      mounted = false;
    };
  }, [isAdminSansEtab, selectedEtabId]);

  const { data, isLoading, isError, refetch } = useQuery<SyntheseDirecteurResponse>({
    queryKey: ['dashboard-directeur', selectedEtabId ?? 'self'],
    queryFn: () =>
      selectedEtabId
        ? directeurService.getSynthese(false, selectedEtabId)
        : directeurService.getSynthese(false),
    enabled: !isAdminSansEtab || Boolean(selectedEtabId),
  });

  const handleRefresh = async () => {
    setIsRefreshing(true);
    try {
      const refreshed = selectedEtabId
        ? await directeurService.getSynthese(true, selectedEtabId)
        : await directeurService.getSynthese(true);
      queryClient.setQueryData(['dashboard-directeur', selectedEtabId ?? 'self'], refreshed);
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
      if (selectedEtabId) {
        await directeurService.exportPdf(false, selectedEtabId);
      } else {
        await directeurService.exportPdf();
      }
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
      if (selectedEtabId) {
        await directeurService.exportCsv(section, false, selectedEtabId);
      } else {
        await directeurService.exportCsv(section);
      }
      success(`Export CSV (${section}) téléchargé.`);
    } catch (err: any) {
      toastError(err.message || 'Erreur lors de l\'export CSV.');
    } finally {
      setExportingSection(null);
    }
  };

  const chartData = useMemo(() => {
    if (!data?.data) return null;
    const { effectifs, finances, academique } = data.data;
    return {
      sexePie: [
        { name: 'Garçons', value: effectifs.par_sexe.masculin, color: '#355CF5' },
        { name: 'Filles', value: effectifs.par_sexe.feminin, color: '#FF6624' },
      ],
      niveauBar: effectifs.par_niveau.map((n) => ({
        name: n.libelle,
        effectif: n.total,
      })),
      encaissementsArea: finances.encaissements_30_derniers_jours.map((p) => ({
        date: p.date.substring(5),
        montant: p.montant,
      })),
      moyennesClasses: academique.par_classe.slice(0, 10).map((c) => ({
        name: c.libelle,
        moyenne: c.moyenne_generale ?? 0,
        reussite: c.taux_reussite ?? 0,
      })),
    };
  }, [data]);

  if (isLoading) {
    return <DashboardSkeleton label="Chargement des indicateurs décisionnels..." />;
  }

  if (isError || !data?.data || !chartData) {
    return (
      <ErrorState
        title="Impossible de charger le tableau de bord"
        message="Une erreur est survenue lors de la récupération des données de gestion."
        onRetry={() => refetch()}
      />
    );
  }

  const { effectifs, academique, assiduite, finances, bulletins } = data.data;
  const genereLeFormatted = data.meta?.genere_le
    ? new Date(data.meta.genere_le).toLocaleString('fr-FR')
    : null;

  const canFinances = auth ? auth.hasPermission('finances.gerer') : true;
  const canVieScolaire = auth ? auth.hasPermission('vie_scolaire.gerer', 'discipline.gerer') : true;
  const canPedagogie = auth ? auth.hasPermission('pedagogie.gerer') : true;

  const priorityItems: PriorityActionItem[] = [];
  if (finances.eleves_en_impaye_count > 0 && canFinances) {
    priorityItems.push({
      id: 'impayes',
      label: 'Impayés de scolarité à relancer',
      detail: `Reste à recouvrer : ${formatFCFA(finances.reste_a_recouvrer)}`,
      count: finances.eleves_en_impaye_count,
      tone: 'danger',
      to: '/directeur/finances',
    });
  }
  if (assiduite.eleves_seuil_franchi_count > 0 && canVieScolaire) {
    priorityItems.push({
      id: 'seuil-absences',
      label: 'Seuil d\'absences dépassé',
      detail: `Seuil établissement : ${assiduite.seuil_etablissement} abs. non justifiées`,
      count: assiduite.eleves_seuil_franchi_count,
      tone: 'warning',
      to: '/directeur/assiduite',
    });
  }
  if (bulletins.total_brouillon > 0 && canPedagogie) {
    priorityItems.push({
      id: 'bulletins-brouillon',
      label: 'Bulletins en attente de publication',
      detail: `${bulletins.total_publie} déjà publiés sur ${bulletins.total_bulletins}`,
      count: bulletins.total_brouillon,
      tone: 'info',
      to: '/directeur/bulletins',
    });
  }

  return (
    <div className="space-y-6">
      {/* En-tête éditorial exécutif */}
      <HeroBanner
        badge="Centre de Pilotage Direction"
        title="Tableau de Bord Directeur"
        subtitle="Supervision en temps réel des effectifs, résultats académiques, recouvrement FCFA et assiduité."
        meta={genereLeFormatted ? `Données générées le ${genereLeFormatted}` : undefined}
        actions={
          <>
            {isAdminSansEtab && etablissementsAdmin.length > 0 && (
              <select
                aria-label="Choisir un établissement"
                value={selectedEtabId ?? ''}
                onChange={(e) => setSelectedEtabId(Number(e.target.value))}
                className="h-9 px-3 rounded-lg text-xs font-medium bg-[#faf6f3] dark:bg-[#0e132b] border border-[#e5d8d0] dark:border-[#252d5c] text-[#181b2e] dark:text-[#eef1fb]"
              >
                {etablissementsAdmin.map((etab) => (
                  <option key={etab.id} value={etab.id}>
                    {etab.nom}
                  </option>
                ))}
              </select>
            )}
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
              variant="primary"
              size="sm"
              onClick={handleExportPdf}
              isLoading={exportingSection === 'pdf'}
              className="bg-[#FF6624] hover:bg-[#d94e12] text-white border-none"
            >
              <Download className="w-3.5 h-3.5" />
              Export PDF A4
            </Button>
          </>
        }
        footer={
          <div className="flex flex-wrap items-center justify-between gap-3">
            {/* Onglets dynamiques */}
            <div className="flex flex-wrap items-center gap-1.5" role="tablist">
              {(
                [
                  { id: 'global', label: 'Vue Globale', icon: <Layers className="w-3.5 h-3.5" /> },
                  { id: 'academique', label: 'Académique', icon: <GraduationCap className="w-3.5 h-3.5" /> },
                  { id: 'finances', label: 'Finances FCFA', icon: <CreditCard className="w-3.5 h-3.5" /> },
                  { id: 'assiduite', label: 'Assiduité & Bulletins', icon: <Activity className="w-3.5 h-3.5" /> },
                ] as const
              ).map((tab) => (
                <button
                  key={tab.id}
                  type="button"
                  role="tab"
                  aria-selected={activeTab === tab.id}
                  onClick={() => setActiveTab(tab.id)}
                  className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                    activeTab === tab.id
                      ? 'bg-[#2329A8] text-white'
                      : 'bg-[#faf6f3] dark:bg-[#1a2147] text-[#4e546d] dark:text-[#c7d0f0] hover:bg-[#eef2ff] dark:hover:bg-[#252d5c]'
                  }`}
                >
                  {tab.icon}
                  {tab.label}
                </button>
              ))}
            </div>

            {/* Barre d'exports CSV rapides */}
            <div className="flex flex-wrap items-center gap-1.5">
              <button
                type="button"
                title="Exporter les effectifs en CSV"
                onClick={() => handleExportCsv('effectifs')}
                className="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-medium bg-[#faf6f3] dark:bg-[#1a2147] border border-[#e5d8d0] dark:border-[#252d5c] hover:border-[#355CF5] text-[#181b2e] dark:text-[#eef1fb] transition-colors"
              >
                <FileSpreadsheet className="w-3 h-3 text-[#EE9B29]" />
                CSV Effectifs
              </button>
              <button
                type="button"
                title="Exporter les résultats académiques en CSV"
                onClick={() => handleExportCsv('academique')}
                className="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-medium bg-[#faf6f3] dark:bg-[#1a2147] border border-[#e5d8d0] dark:border-[#252d5c] hover:border-[#355CF5] text-[#181b2e] dark:text-[#eef1fb] transition-colors"
              >
                <FileSpreadsheet className="w-3 h-3 text-[#EE9B29]" />
                CSV Académique
              </button>
              <button
                type="button"
                title="Exporter les finances en CSV"
                onClick={() => handleExportCsv('finances')}
                className="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-medium bg-[#faf6f3] dark:bg-[#1a2147] border border-[#e5d8d0] dark:border-[#252d5c] hover:border-[#355CF5] text-[#181b2e] dark:text-[#eef1fb] transition-colors"
              >
                <FileSpreadsheet className="w-3 h-3 text-[#EE9B29]" />
                CSV Finances
              </button>
              <button
                type="button"
                title="Exporter l'assiduité en CSV"
                onClick={() => handleExportCsv('assiduite')}
                className="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-medium bg-[#faf6f3] dark:bg-[#1a2147] border border-[#e5d8d0] dark:border-[#252d5c] hover:border-[#355CF5] text-[#181b2e] dark:text-[#eef1fb] transition-colors"
              >
                <FileSpreadsheet className="w-3 h-3 text-[#EE9B29]" />
                CSV Assiduité
              </button>
            </div>
          </div>
        }
      />

      {/* Assistant d'onboarding pas à pas (configuration initiale) */}
      <OnboardingWizard />

      {/* Cockpit Opérationnel : À traiter aujourd'hui */}
      <PriorityActionBar items={priorityItems} />

      {/* Grille Bento KPI principale (toujours visible) */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <FuturisticKpiTile
          label="Inscrits Actifs"
          value={effectifs.total_actifs}
          icon={<Users className="w-5 h-5" />}
          accent="blue"
          progress={effectifs.par_sexe.taux_feminin ?? 50}
          subtext={`${effectifs.par_sexe.masculin} G · ${effectifs.par_sexe.feminin} F`}
          action={
            <Badge variant="info" size="sm">
              {effectifs.par_classe.length} classes
            </Badge>
          }
        />

        <FuturisticKpiTile
          label="Moyenne Générale"
          value={
            academique.moyenne_generale_etablissement !== null
              ? `${academique.moyenne_generale_etablissement} / 20`
              : '—'
          }
          icon={<GraduationCap className="w-5 h-5" />}
          accent="indigo"
          progress={academique.taux_reussite_global ?? 0}
          subtext={`Taux de réussite : ${academique.taux_reussite_global ?? 0} %`}
          action={<TrendingUp className="w-4 h-4 text-[#355CF5]" />}
        />

        <FuturisticKpiTile
          label="Recouvrement"
          value={`${finances.taux_recouvrement} %`}
          icon={<CreditCard className="w-5 h-5" />}
          accent="gold"
          featured
          progress={finances.taux_recouvrement}
          subtext={`Encaissé : ${formatFCFA(finances.total_encaisse)}`}
          action={
            <Badge variant={finances.eleves_en_impaye_count > 0 ? 'danger' : 'success'} size="sm">
              {finances.eleves_en_impaye_count} impayés
            </Badge>
          }
        />

        <FuturisticKpiTile
          label="Assiduité & Alertes"
          value={assiduite.total_absences_non_justifiees}
          icon={<CalendarCheck className="w-5 h-5" />}
          accent="orange"
          progress={assiduite.taux_absenteisme ?? 0}
          subtext={`Absences non justifiées / ${assiduite.total_absences} total`}
          action={
            assiduite.eleves_seuil_franchi_count > 0 ? (
              <Badge variant="danger" size="sm">
                {assiduite.eleves_seuil_franchi_count} seuil
              </Badge>
            ) : (
              <Badge variant="success" size="sm">
                RAS
              </Badge>
            )
          }
        />
      </div>

      {/* Jauges de performance synthétiques */}
      <Card
        title="Indice de Performance Global"
        subtitle="Synthèse visuelle de la réussite scolaire, du recouvrement financier et de la publication des bulletins."
      >
        <div className="grid grid-cols-1 md:grid-cols-4 gap-6 items-center">
          <div className="flex justify-around md:col-span-3 flex-wrap gap-6">
            <RadialGauge
              percentage={academique.taux_reussite_global ?? 0}
              color="#355CF5"
              label="Réussite scolaire"
              valueText={`${Math.round(academique.taux_reussite_global ?? 0)}%`}
            />
            <RadialGauge
              percentage={finances.taux_recouvrement}
              color="#EE9B29"
              label="Recouvrement FCFA"
              valueText={`${Math.round(finances.taux_recouvrement)}%`}
            />
            <RadialGauge
              percentage={bulletins.taux_publication ?? 0}
              color="#2329A8"
              label="Bulletins publiés"
              valueText={`${Math.round(bulletins.taux_publication ?? 0)}%`}
            />
            <RadialGauge
              percentage={effectifs.par_sexe.taux_feminin ?? 0}
              color="#FF6624"
              label="Part filles"
              valueText={`${Math.round(effectifs.par_sexe.taux_feminin ?? 0)}%`}
            />
          </div>

          <div className="p-4 rounded-xl bg-[#F2E7E1]/80 border border-[#e5d4cb] space-y-2 text-xs">
            <div className="flex items-center justify-between">
              <span className="text-[#5a607a]">Total attendu</span>
              <span className="font-bold text-[#2329A8]">{formatFCFA(finances.total_attendu)}</span>
            </div>
            <div className="flex items-center justify-between">
              <span className="text-[#5a607a]">Total encaissé</span>
              <span className="font-bold text-[#0f8a5f]">{formatFCFA(finances.total_encaisse)}</span>
            </div>
            <div className="flex items-center justify-between pt-1.5 border-t border-[#e5d4cb]">
              <span className="text-[#5a607a]">Reste à recouvrer</span>
              <span className="font-extrabold text-[#FF6624]">{formatFCFA(finances.reste_a_recouvrer)}</span>
            </div>
          </div>
        </div>
      </Card>

      {/* Section Effectifs + Finances (Vue Globale ou Finances) */}
      {(activeTab === 'global' || activeTab === 'finances') && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <Card
            title="Encaissements des 30 derniers jours"
            subtitle="Flux journalier des règlements en FCFA."
            className="lg:col-span-2"
          >
            <div className="h-64 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <AreaChart data={chartData.encaissementsArea}>
                  <defs>
                    <linearGradient id="scolarisBlueGrad" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="5%" stopColor="#355CF5" stopOpacity={0.28} />
                      <stop offset="95%" stopColor="#355CF5" stopOpacity={0.02} />
                    </linearGradient>
                  </defs>
                  <CartesianGrid strokeDasharray="3 3" stroke={chartTheme.gridStroke} />
                  <XAxis dataKey="date" tick={{ fontSize: 11, fill: chartTheme.axisTick }} />
                  <YAxis tick={{ fontSize: 11, fill: chartTheme.axisTick }} />
                  <Tooltip
                    formatter={(val: any) => [formatFCFA(Number(val)), 'Encaissé']}
                    contentStyle={chartTheme.tooltipStyle}
                  />
                  <Area
                    type="monotone"
                    dataKey="montant"
                    stroke="#355CF5"
                    strokeWidth={2.5}
                    fill="url(#scolarisBlueGrad)"
                  />
                </AreaChart>
              </ResponsiveContainer>
            </div>
          </Card>

          <Card title="Répartition par Sexe" subtitle="Équilibre démographique des inscrits actifs.">
            <div className="h-52 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                  <Pie
                    data={chartData.sexePie}
                    cx="50%"
                    cy="50%"
                    innerRadius={48}
                    outerRadius={74}
                    paddingAngle={4}
                    dataKey="value"
                  >
                    {chartData.sexePie.map((entry, idx) => (
                      <Cell key={idx} fill={entry.color} />
                    ))}
                  </Pie>
                  <Tooltip />
                </PieChart>
              </ResponsiveContainer>
            </div>
            <div className="flex items-center justify-center gap-5 text-xs pt-2 border-t border-[#F2E7E1]">
              <span className="inline-flex items-center gap-1.5 font-semibold text-[#2329A8]">
                <span className="w-2.5 h-2.5 rounded-full bg-[#355CF5]" />
                Garçons ({effectifs.par_sexe.masculin})
              </span>
              <span className="inline-flex items-center gap-1.5 font-semibold text-[#d94e12]">
                <span className="w-2.5 h-2.5 rounded-full bg-[#FF6624]" />
                Filles ({effectifs.par_sexe.feminin})
              </span>
            </div>
          </Card>
        </div>
      )}

      {/* Section Académique (Vue Globale ou Académique) */}
      {(activeTab === 'global' || activeTab === 'academique') && (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <Card title="Effectifs par Niveau" subtitle="Distribution des apprenants par niveau d'étude.">
            <div className="h-64 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={chartData.niveauBar}>
                  <CartesianGrid strokeDasharray="3 3" stroke={chartTheme.gridStroke} />
                  <XAxis dataKey="name" tick={{ fontSize: 11, fill: chartTheme.axisTick }} />
                  <YAxis tick={{ fontSize: 11, fill: chartTheme.axisTick }} />
                  <Tooltip contentStyle={chartTheme.tooltipStyle} />
                  <Bar dataKey="effectif" fill="#2329A8" radius={[8, 8, 0, 0]} />
                </BarChart>
              </ResponsiveContainer>
            </div>
          </Card>

          <Card
            title="Moyennes Générales par Classe"
            subtitle="Performance académique sur les évaluations publiées (hors examens blancs)."
          >
            <div className="h-64 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={chartData.moyennesClasses}>
                  <CartesianGrid strokeDasharray="3 3" stroke={chartTheme.gridStroke} />
                  <XAxis dataKey="name" tick={{ fontSize: 11, fill: chartTheme.axisTick }} />
                  <YAxis domain={[0, 20]} tick={{ fontSize: 11, fill: chartTheme.axisTick }} />
                  <Tooltip
                    formatter={(val: any) => [`${Number(val).toFixed(2)} / 20`, 'Moyenne']}
                    contentStyle={chartTheme.tooltipStyle}
                  />
                  <Bar dataKey="moyenne" fill="#355CF5" radius={[8, 8, 0, 0]} />
                </BarChart>
              </ResponsiveContainer>
            </div>
          </Card>
        </div>
      )}

      {/* Section Assiduité & Bulletins (Vue Globale ou Assiduité) */}
      {(activeTab === 'global' || activeTab === 'assiduite') && (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <Card
            title="Avancement des Bulletins"
            subtitle="Cycle de validation et de publication officielle."
          >
            <div className="grid grid-cols-3 gap-3 mb-4">
              <div className="p-3.5 rounded-xl bg-[#F2E7E1]/70 border border-[#e5d4cb] text-center">
                <p className="text-[11px] font-semibold uppercase text-[#5a607a]">Brouillons</p>
                <p className="font-display text-2xl font-extrabold text-[#2329A8] mt-1">
                  {bulletins.total_brouillon}
                </p>
              </div>
              <div className="p-3.5 rounded-xl bg-[#fff6e5] border border-[#EE9B29]/40 text-center">
                <p className="text-[11px] font-semibold uppercase text-[#9c6006]">Validés</p>
                <p className="font-display text-2xl font-extrabold text-[#9c6006] mt-1">
                  {bulletins.total_valide}
                </p>
              </div>
              <div className="p-3.5 rounded-xl bg-[#eef2ff] border border-[#c7d2fe] text-center">
                <p className="text-[11px] font-semibold uppercase text-[#2329A8]">Publiés</p>
                <p className="font-display text-2xl font-extrabold text-[#355CF5] mt-1">
                  {bulletins.total_publie}
                </p>
              </div>
            </div>
            <div className="flex items-center justify-between text-xs text-[#5a607a]">
              <span className="inline-flex items-center gap-1.5">
                <FileText className="w-4 h-4 text-[#355CF5]" />
                {`Total : ${bulletins.total_bulletins} bulletins générés`}
              </span>
              <Badge variant="info">{bulletins.taux_publication ?? 0} % publiés</Badge>
            </div>
          </Card>

          <Card
            title="Alertes d'Absentéisme"
            subtitle={`Seuil d'alerte établissement : ${assiduite.seuil_etablissement} absences non justifiées.`}
          >
            {assiduite.top_10_eleves_absents.length === 0 ? (
              <div className="py-8 text-center text-xs text-[#5a607a]">
                Aucun dépassement critique d'absences non justifiées sur la période.
              </div>
            ) : (
              <div className="divide-y divide-[#F2E7E1] max-h-56 overflow-y-auto">
                {assiduite.top_10_eleves_absents.slice(0, 6).map((el: any, idx: number) => (
                  <div key={el.eleve_id ?? idx} className="py-2.5 flex items-center justify-between text-xs">
                    <div className="flex items-center gap-2.5">
                      <AlertTriangle className="w-4 h-4 text-[#FF6624] shrink-0" />
                      <div>
                        <p className="font-semibold text-[#181b2e]">
                          {el.nom} {el.prenoms}
                        </p>
                        <p className="text-[11px] text-[#5a607a]">
                          {el.classe || '—'} · {el.matricule}
                        </p>
                      </div>
                    </div>
                    <Badge variant="danger">{el.cumul_non_justifie} abs.</Badge>
                  </div>
                ))}
              </div>
            )}
          </Card>
        </div>
      )}
    </div>
  );
};
