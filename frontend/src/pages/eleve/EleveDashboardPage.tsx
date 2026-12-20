import React from 'react';
import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import {
  ResponsiveContainer,
  AreaChart,
  Area,
  XAxis,
  YAxis,
  Tooltip,
  CartesianGrid,
} from 'recharts';
import {
  Award,
  BookOpen,
  Calendar,
  CalendarCheck,
  FileText,
  Bot,
  GraduationCap,
  Download,
  ArrowRight,
} from 'lucide-react';
import { eleveService } from '../../services/eleveService';
import {
  HeroBanner,
  FuturisticKpiTile,
  PriorityActionBar,
  PriorityActionItem,
  DashboardSkeleton,
  useChartTheme,
} from '../../components/dashboard/DashboardWidgets';
import { EmploiDuTempsApercuWidget } from '../../components/dashboard/EmploiDuTempsApercuWidget';
import { Card } from '../../components/ui/Card';
import { ErrorState } from '../../components/ui/ErrorState';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { formatDate } from '../../utils/formatters';
import { useToast } from '../../components/ui/Toast';

export const EleveDashboardPage: React.FC = () => {
  const { error: toastError } = useToast();
  const chartTheme = useChartTheme();

  const { data, isLoading, isError, refetch } = useQuery({
    queryKey: ['dashboard-eleve'],
    queryFn: () => eleveService.getDashboard(),
  });

  if (isLoading) {
    return <DashboardSkeleton label="Chargement de votre espace élève..." />;
  }

  if (isError || !data?.data) {
    return (
      <ErrorState
        message="Impossible de charger votre tableau de bord élève."
        onRetry={() => refetch()}
      />
    );
  }

  const d = data.data;
  const eleve = d.eleve;
  const dernier = d.dernier_bulletin;
  const moyenneStr =
    dernier && dernier.moyenne_generale !== null
      ? `${dernier.moyenne_generale.toFixed(2).replace('.', ',')} / 20`
      : 'En attente';

  const handleDownloadPdf = async (id: number, periode: string) => {
    try {
      await eleveService.telechargerBulletinPdf(id, periode);
    } catch {
      toastError('Impossible de télécharger ce bulletin PDF.');
    }
  };

  const priorityItems: PriorityActionItem[] = [];
  if (d.assiduite.non_justifiees > 0) {
    priorityItems.push({
      id: 'eleve-absences',
      label: 'Absences non justifiées à suivre',
      detail: `${d.assiduite.retards} retard(s) enregistré(s)`,
      count: d.assiduite.non_justifiees,
      tone: 'warning',
      to: '/eleve/assiduite',
    });
  }
  if (dernier) {
    priorityItems.push({
      id: 'eleve-bulletin',
      label: `Bulletin ${dernier.periode} disponible`,
      detail: `Moyenne : ${moyenneStr}`,
      tone: 'success',
      to: '/eleve/bulletins',
    });
  }
  priorityItems.push({
    id: 'eleve-scolabot',
    label: 'Préparer mes révisions avec ScolaBot',
    detail: 'Simuler mon objectif de moyenne ou réviser un cours',
    tone: 'info',
    to: '/eleve/scolabot',
  });

  return (
    <div className="space-y-6">
      <HeroBanner
        badge={eleve.classe ? `${eleve.classe.libelle}${eleve.classe.serie ? ` · Série ${eleve.classe.serie}` : ''}` : 'Espace Élève'}
        title={`Bonjour, ${eleve.prenoms} ${eleve.nom}`}
        subtitle={`Matricule ${eleve.matricule}${eleve.classe?.professeur_principal ? ` · Professeur principal : ${eleve.classe.professeur_principal}` : ''}`}
        meta={d.annee_scolaire ? `Année scolaire ${d.annee_scolaire.libelle}` : undefined}
        actions={
          <>
            <Link to="/eleve/scolabot">
              <Button size="sm" className="bg-[#FF6624] hover:bg-[#e55517] text-white border-none">
                <Bot className="w-4 h-4" />
                Demander à ScolaBot
              </Button>
            </Link>
            <Link to="/eleve/emploi-du-temps">
              <Button size="sm" variant="secondary">
                <Calendar className="w-4 h-4" />
                Emploi du temps
              </Button>
            </Link>
            <Link to="/eleve/notes">
              <Button variant="outline" size="sm">
                <BookOpen className="w-4 h-4" />
                Toutes mes notes
              </Button>
            </Link>
          </>
        }
      />

      <PriorityActionBar title="Mes raccourcis" items={priorityItems} />

      {/* 4 KPIs principaux */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <FuturisticKpiTile
          label="Dernière moyenne"
          value={moyenneStr}
          icon={<Award className="w-5 h-5" />}
          accent="blue"
          subtext={dernier ? dernier.periode : 'Aucun bulletin publié'}
        />
        <FuturisticKpiTile
          label="Classement"
          value={dernier?.rang ? `${dernier.rang}e${dernier.effectif ? ` / ${dernier.effectif}` : ''}` : '—'}
          icon={<GraduationCap className="w-5 h-5" />}
          accent="indigo"
          subtext={dernier?.decision || 'Rang du dernier bulletin'}
        />
        <FuturisticKpiTile
          label="Notes publiées"
          value={d.total_notes_publiees}
          icon={<BookOpen className="w-5 h-5" />}
          accent="gold"
          subtext="Interrogations & devoirs"
        />
        <FuturisticKpiTile
          label="Absences non justifiées"
          value={d.assiduite.non_justifiees}
          icon={<CalendarCheck className="w-5 h-5" />}
          accent="orange"
          subtext={`${d.assiduite.retards} retard(s) · ${d.assiduite.justifiees} justifiée(s)`}
        />
      </div>

      {/* Évolution des moyennes + Dernier bulletin */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <Card
          title="Évolution de mes moyennes"
          subtitle="Moyennes générales des bulletins publiés"
          className="lg:col-span-7"
        >
          {d.evolution_moyennes.length > 0 ? (
            <div className="h-56 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <AreaChart data={d.evolution_moyennes}>
                  <defs>
                    <linearGradient id="eleveMoyGrad" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="5%" stopColor="#355CF5" stopOpacity={0.35} />
                      <stop offset="95%" stopColor="#355CF5" stopOpacity={0} />
                    </linearGradient>
                  </defs>
                  <CartesianGrid strokeDasharray="3 3" stroke={chartTheme.gridStroke} />
                  <XAxis dataKey="periode" tick={{ fontSize: 11, fill: chartTheme.axisTick }} />
                  <YAxis domain={[0, 20]} tick={{ fontSize: 11, fill: chartTheme.axisTick }} />
                  <Tooltip
                    formatter={(v: any) => [`${Number(v).toFixed(2)} / 20`, 'Moyenne']}
                    contentStyle={chartTheme.tooltipStyle}
                  />
                  <Area
                    type="monotone"
                    dataKey="moyenne"
                    stroke="#2329A8"
                    strokeWidth={2.5}
                    fill="url(#eleveMoyGrad)"
                  />
                </AreaChart>
              </ResponsiveContainer>
            </div>
          ) : (
            <p className="text-xs text-[#5a607a] py-10 text-center">
              Le graphique apparaîtra dès la publication de votre premier bulletin.
            </p>
          )}
        </Card>

        <Card
          title="Mon dernier bulletin"
          subtitle="Document officiel scellé avec QR code"
          className="lg:col-span-5"
        >
          {dernier ? (
            <div className="space-y-4">
              <div className="p-4 rounded-xl bg-[#faf6f3] border border-[#e5d8d0] space-y-2">
                <div className="flex items-center justify-between">
                  <span className="text-xs font-bold text-[#2329A8]">{dernier.periode}</span>
                  <Badge variant="success">Publié</Badge>
                </div>
                <p className="font-display text-2xl font-extrabold text-[#181b2e]">{moyenneStr}</p>
                {dernier.decision && (
                  <p className="text-xs text-[#5a607a]">Décision : {dernier.decision}</p>
                )}
              </div>
              <Button
                variant="primary"
                size="sm"
                className="w-full"
                onClick={() => handleDownloadPdf(dernier.id, dernier.periode)}
              >
                <Download className="w-4 h-4" />
                Télécharger mon bulletin (PDF)
              </Button>
              <Link
                to="/eleve/bulletins"
                className="inline-flex items-center gap-1 text-xs font-semibold text-[#355CF5] hover:underline"
              >
                Voir tous mes bulletins <ArrowRight className="w-3.5 h-3.5" />
              </Link>
            </div>
          ) : (
            <div className="py-8 text-center space-y-2">
              <FileText className="w-8 h-8 text-[#d6c8bf] mx-auto" />
              <p className="text-xs text-[#5a607a]">Aucun bulletin publié pour le moment.</p>
            </div>
          )}
        </Card>
      </div>

      {/* Dernières notes publiées + Suivi / faits */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <Card
          title="Mes dernières notes publiées"
          subtitle="Interrogations et devoirs"
          className="lg:col-span-7"
        >
          {d.notes_recentes.length === 0 ? (
            <p className="text-xs text-[#5a607a] py-6 text-center">
              Aucune note publiée pour l&apos;instant.
            </p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs">
                <thead>
                  <tr className="border-b border-[#ece3dd] text-[#5a607a]">
                    <th className="py-2 pr-3">Matière</th>
                    <th className="py-2 pr-3">Évaluation</th>
                    <th className="py-2 pr-3">Note</th>
                    <th className="py-2">Date</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-[#F2E7E1]">
                  {d.notes_recentes.slice(0, 8).map((n) => (
                    <tr key={n.id}>
                      <td className="py-2.5 pr-3 font-semibold text-[#181b2e]">{n.matiere}</td>
                      <td className="py-2.5 pr-3 text-[#5a607a]">{n.evaluation_titre}</td>
                      <td className="py-2.5 pr-3">
                        {n.absent ? (
                          <Badge variant="warning">Absent</Badge>
                        ) : (
                          <span className="font-bold text-[#2329A8]">
                            {n.valeur !== null ? `${n.valeur.toFixed(2).replace('.', ',')} / ${n.bareme}` : '—'}
                          </span>
                        )}
                      </td>
                      <td className="py-2.5 text-[#5a607a]">
                        {n.date_evaluation ? formatDate(n.date_evaluation) : '—'}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </Card>

        <Card
          title="Suivi & faits partagés"
          subtitle="Félicitations et remarques de l'équipe éducative"
          className="lg:col-span-5"
        >
          {d.faits.length === 0 ? (
            <p className="text-xs text-[#5a607a] py-6 text-center">
              Aucun fait particulier signalé sur votre dossier.
            </p>
          ) : (
            <div className="space-y-3">
              {d.faits.slice(0, 5).map((f) => (
                <div key={f.id} className="p-3 rounded-xl bg-[#faf6f3] border border-[#e5d8d0] space-y-1">
                  <div className="flex items-center justify-between gap-2">
                    <span className="text-xs font-bold text-[#181b2e]">{f.titre}</span>
                    <Badge variant={f.type === 'felicitation' ? 'success' : f.gravite === 'urgent' ? 'danger' : 'info'}>
                      {f.type}
                    </Badge>
                  </div>
                  <p className="text-xs text-[#5a607a]">{f.description}</p>
                  {f.date_fait && (
                    <p className="text-[10px] text-[#848aa3]">{formatDate(f.date_fait)}</p>
                  )}
                </div>
              ))}
            </div>
          )}
        </Card>
      </div>

      {/* Emploi du temps de l'élève directement sur son tableau de bord */}
      <EmploiDuTempsApercuWidget
        titre="Mon emploi du temps"
        sousTitre={eleve.classe ? `Classe ${eleve.classe.libelle}` : undefined}
        lienComplet="/eleve/emploi-du-temps"
      />
    </div>
  );
};
