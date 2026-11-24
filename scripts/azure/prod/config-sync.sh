#!/bin/bash
set -e
set -E

echo "Config Sync Script"
echo "Started: "`date`

SITES=$(ssh -t $REMOTE 'cd '"$SITE_DIR"' && SITES=$('"$DRUSH_DIR"' sfl --fields);echo "$SITES"')

echo "$SITES"

RUN=5
for i in $SITES; do
    (
#      s=${i::-1}
      echo "$i.mecklenburgacsf.acsitefactory.com: starting update process"
      $COMPOSER_BIN/drush @template.01live -l $i.mecklenburgacsf.acsitefactory.com  updb -y
      $COMPOSER_BIN/drush @template.01live -l $i.mecklenburgacsf.acsitefactory.com cim -y || true
      $COMPOSER_BIN/drush @template.01live -l $i.mecklenburgacsf.acsitefactory.com cim -y || true
      $COMPOSER_BIN/drush @template.01live -l $i.mecklenburgacsf.acsitefactory.com cim -y
      $COMPOSER_BIN/drush @template.01live -l $i.mecklenburgacsf.acsitefactory.com cr -y

      # Re-queue all items for indexing.
      $COMPOSER_BIN/drush @template.01live -l $i.mecklenburgacsf.acsitefactory.com search-api:reset-tracker -y
      $COMPOSER_BIN/drush @template.01live -l $i.mecklenburgacsf.acsitefactory.com search-api:index content --batch-size=300 -y

      # TODO: Uncomment after services search moved to stage.
      # $COMPOSER_BIN/drush @template.01live -l $i.mecklenburgacsf.acsitefactory.com search-api:index services --batch-size=300 -y
      echo "$i.mecklenburgacsf.acsitefactory.com: finished update process"
    ) &

    # allow to execute up to $N jobs in parallel
    if [[ $(jobs -r -p | wc -l) -ge $RUN ]]; then
        # now there are $N jobs already running, so wait here for any job
        # to be finished so there is a place to start next one.
        wait -n
    fi
done

# no more jobs to be started but wait for pending jobs
# (all need to be finished)
wait

echo "Completed: "`date`
