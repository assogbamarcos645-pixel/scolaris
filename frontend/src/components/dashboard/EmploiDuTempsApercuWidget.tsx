import React, { useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Calendar, Clock, MapPin, User, ArrowRight } from 'lucide-react';
import { viePedagogiqueService, CreneauEdt } from '../../services/viePedagogiqueService';
import { Card } from '../ui/Card';
import { Badge } from '../ui/Badge';
import { cn } from '../../utils/cn';

const JOURS = [
  { id: 1, short: 'Lun', full: 'Lundi' },
  { id: 2, short: 'Mar', full: 'Mardi' },
  { id: 3, short: 'Mer', full: 'Mercredi' },
  { id: 4, short: 'Jeu', full: 'Jeudi' },
  { id: 5, short: 'Ven', full: 'Vendredi' },
  { id: 6, short: 'Sam', full: 'Samedi' },
];

interface EmploiDuTempsApercuWidgetProps {
  eleveId?: number;
  titre?: string;
  sousTitre?: string;
  lienComplet: string;
}

export const EmploiDuTempsApercuWidget: React.FC<EmploiDuTempsApercuWidgetProps> = ({
  eleveId,
  titre = 'Emploi du temps de la semaine',
  sousTitre,
  lienComplet,
}) => {
  // Par défaut : jour actuel (lundi=1 ... samedi=6, dimanche -> lundi)
  const todayJs = new Date().getDay();
  const defaultDay = todayJs >= 1 && todayJs <= 6 ? todayJs : 1;
  const [selectedDay, setSelectedDay] = useState<number>(defaultDay);

  const { data: creneaux = [], isLoading } = useQuery<CreneauEdt[]>({
    queryKey: ['widget-emploi-du-temps', eleveId ?? 'self'],
    queryFn: () =>
      viePedagogiqueService.getEmploiDuTemps(eleveId ? { eleve_id: eleveId } : undefined),
  });

  const creneauxParJour = useMemo(() => {
    const map: Record<number, CreneauEdt[]> = { 1: [], 2: [], 3: [], 4: [], 5: [], 6: [] };
    for (const c of creneaux) {
      if (!map[c.jour_semaine]) map[c.jour_semaine] = [];
      map[c.jour_semaine].push(c);
    }
    return map;
  }, [creneaux]);

  const creneauxDuJour = creneauxParJour[selectedDay] || [];
  const jourActif = JOURS.find((j) => j.id === selectedDay) || JOURS[0];

  return (
    <Card className="p-5 sm:p-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div className="flex items-center gap-3">
          <div className="w-10 h-10 rounded-xl bg-[#eef2ff] dark:bg-[#1d275c] text-[#2329A8] dark:text-[#93c5fd] flex items-center justify-center flex-shrink-0">
            <Calendar className="w-5 h-5" />
          </div>
          <div>
            <h2 className="font-display text-base sm:text-lg font-bold text-[#181b2e] dark:text-white">
              {titre}
            </h2>
            <p className="text-xs text-[#5a607a] dark:text-[#b4bddf]">
              {sousTitre || `${creneaux.length} séance(s) programmée(s) sur la semaine`}
            </p>
          </div>
        </div>

        <Link
          to={lienComplet}
          className="inline-flex items-center gap-1.5 text-xs font-bold text-[#2329A8] dark:text-[#93c5fd] hover:underline self-start sm:self-center"
        >
          Emploi du temps complet
          <ArrowRight className="w-3.5 h-3.5" />
        </Link>
      </div>

      {/* Sélecteur rapide de jour (Lun -> Sam) */}
      <div className="flex items-center gap-1.5 overflow-x-auto pb-2 mb-4">
        {JOURS.map((j) => {
          const count = (creneauxParJour[j.id] || []).length;
          const isSelected = selectedDay === j.id;
          return (
            <button
              key={j.id}
              type="button"
              onClick={() => setSelectedDay(j.id)}
              className={cn(
                'flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap',
                isSelected
                  ? 'bg-[#2329A8] text-white'
                  : 'bg-[#f4f6fb] dark:bg-[#192045] text-[#4c536e] dark:text-[#b4bddf] hover:bg-[#e8edf8] dark:hover:bg-[#232c5c]'
              )}
            >
              <span>{j.short}</span>
              <span
                className={cn(
                  'px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums',
                  isSelected
                    ? 'bg-white/20 text-white'
                    : 'bg-white dark:bg-[#111633] text-[#5a607a] dark:text-[#93c5fd]'
                )}
              >
                {count}
              </span>
            </button>
          );
        })}
      </div>

      {isLoading ? (
        <div className="py-6 text-center text-xs text-[#5a607a] dark:text-[#b4bddf]">
          Chargement de l&apos;emploi du temps...
        </div>
      ) : creneauxDuJour.length === 0 ? (
        <div className="rounded-xl border border-dashed border-[#dce2f0] dark:border-[#2a3466] p-6 text-center text-xs text-[#5a607a] dark:text-[#b4bddf]">
          {creneaux.length === 0
            ? "Aucun créneau d'emploi du temps n'est encore publié pour cette classe."
            : `Aucun cours programmé le ${jourActif.full.toLowerCase()}. Sélectionnez un autre jour ci-dessus.`}
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
          {creneauxDuJour.map((c) => {
            const isSpecial = c.type_seance && c.type_seance !== 'regulier';
            return (
              <div
                key={c.id}
                className={cn(
                  'rounded-xl border p-3.5 space-y-2',
                  isSpecial
                    ? 'border-[#FF6624]/45 bg-[#fff7f3] dark:bg-[#2a1a16] dark:border-[#FF6624]/50'
                    : 'border-[#e6eaf4] dark:border-[#252d5c] bg-[#f8faff] dark:bg-[#13193b]'
                )}
              >
                <div className="flex items-center justify-between gap-2 flex-wrap">
                  <span className="inline-flex items-center gap-1 text-[11px] font-bold text-[#FF6624] tabular-nums">
                    <Clock className="w-3.5 h-3.5" />
                    {c.heure_debut} – {c.heure_fin}
                  </span>
                  <div className="flex items-center gap-1">
                    {c.type_seance === 'rattrapage' && (
                      <Badge variant="warning" className="text-[10px]">
                        Rattrapage{c.date_specifique ? ` · ${c.date_specifique.split('-').reverse().slice(0, 2).join('/')}` : ''}
                      </Badge>
                    )}
                    {c.type_seance === 'occasionnel' && (
                      <Badge variant="info" className="text-[10px]">
                        Occasionnel{c.date_specifique ? ` · ${c.date_specifique.split('-').reverse().slice(0, 2).join('/')}` : ''}
                      </Badge>
                    )}
                    {c.salle && (
                      <Badge variant="neutral" className="text-[10px]">
                        <MapPin className="w-3 h-3 mr-0.5 inline" />
                        {c.salle}
                      </Badge>
                    )}
                  </div>
                </div>
                <p className="font-display text-sm font-bold text-[#181b2e] dark:text-white">
                  {c.matiere_libelle}
                </p>
                {c.motif && (
                  <p className="text-[11px] text-[#9c4213] dark:text-[#fdba74] leading-snug">
                    {c.motif}
                  </p>
                )}
                {c.enseignant_nom && (
                  <p className="inline-flex items-center gap-1.5 text-[11.5px] text-[#5a607a] dark:text-[#b4bddf]">
                    <User className="w-3 h-3" />
                    <span>{c.enseignant_nom}</span>
                  </p>
                )}
              </div>
            );
          })}
        </div>
      )}
    </Card>
  );
};
