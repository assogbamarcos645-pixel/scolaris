import React from 'react';
import { useQuery } from '@tanstack/react-query';
import { enseignantService, Affectation } from '../../services/enseignantService';
import { Card } from '../../components/ui/Card';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Spinner } from '../../components/ui/Spinner';
import { ErrorState } from '../../components/ui/ErrorState';
import { EmptyState } from '../../components/ui/EmptyState';
import { BookOpen, Award, CalendarCheck, Users, ArrowRight } from 'lucide-react';
import { Link } from 'react-router-dom';

export const MesClassesPage: React.FC = () => {
  const { data: affectations = [], isLoading, isError, error, refetch } = useQuery<Affectation[]>({
    queryKey: ['mes-affectations'],
    queryFn: () => enseignantService.getMesAffectations(),
  });

  if (isLoading) {
    return (
      <div className="flex justify-center items-center py-20">
        <Spinner size="lg" />
      </div>
    );
  }

  if (isError) {
    return (
      <ErrorState
        title="Erreur lors de la récupération de vos affectations"
        message={(error as any)?.message || 'Impossible de charger vos classes et matières.'}
        onRetry={() => refetch()}
      />
    );
  }

  return (
    <div className="space-y-6">
      {/* En-tête */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-900 tracking-tight">Mes Classes et Matières</h2>
          <p className="text-xs text-slate-500 mt-1">
            Affectations pédagogiques pour l'année scolaire en cours.
          </p>
        </div>
      </div>

      {affectations.length === 0 ? (
        <EmptyState
          title="Aucune affectation trouvée"
          description="Vous n'êtes actuellement affecté à aucune classe pour l'année scolaire courante. Contactez votre direction d'établissement."
        />
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          {affectations.map((aff) => (
            <div
              key={aff.id}
              className="bg-white border border-slate-200/80 rounded-xl shadow-sm p-5 flex flex-col justify-between hover:shadow-md transition-shadow"
            >
              <div>
                <div className="flex items-start justify-between gap-2 mb-3">
                  <div className="flex items-center gap-2">
                    <div className="w-10 h-10 rounded-lg bg-primary-50 text-primary-700 flex items-center justify-center font-bold">
                      <BookOpen className="w-5 h-5" />
                    </div>
                    <div>
                      <h3 className="text-base font-bold text-slate-900">{aff.classe?.libelle}</h3>
                      <p className="text-xs text-slate-500">{aff.matiere?.libelle} ({aff.matiere?.code})</p>
                    </div>
                  </div>
                  {aff.est_professeur_principal && (
                    <Badge variant="warning">Prof. Principal</Badge>
                  )}
                </div>

                <div className="bg-slate-50 rounded-lg p-3 text-xs text-slate-600 space-y-1 mb-4 border border-slate-100">
                  <div className="flex justify-between">
                    <span>Matière :</span>
                    <span className="font-semibold text-slate-800">{aff.matiere?.libelle}</span>
                  </div>
                  <div className="flex justify-between">
                    <span>Code Matière :</span>
                    <span className="font-mono text-slate-700">{aff.matiere?.code}</span>
                  </div>
                  <div className="flex justify-between">
                    <span>Année Scolaire :</span>
                    <span className="text-slate-700">{aff.annee_scolaire?.libelle || 'Courante'}</span>
                  </div>
                </div>
              </div>

              {/* Raccourcis d'actions */}
              <div className="grid grid-cols-2 gap-2 pt-3 border-t border-slate-100">
                <Link
                  to={`/enseignant/evaluations?classe_id=${aff.classe_id}&matiere_id=${aff.matiere_id}`}
                  className="w-full"
                >
                  <Button variant="outline" size="sm" className="w-full text-xs">
                    <Award className="w-3.5 h-3.5" />
                    Évaluations
                  </Button>
                </Link>
                <Link
                  to={`/enseignant/appel?classe_id=${aff.classe_id}&matiere_id=${aff.matiere_id}`}
                  className="w-full"
                >
                  <Button variant="outline" size="sm" className="w-full text-xs">
                    <CalendarCheck className="w-3.5 h-3.5" />
                    Appel
                  </Button>
                </Link>
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  );
};
