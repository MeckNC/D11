#!/bin/sh -i

XFIND="zend_extension"
case "$1" in
        on)
            XREPLACE="$XFIND"
            XFIND=";$XFIND"
            ;;

        off)
            XREPLACE=";$XFIND"
            ;;

        *)
            echo $"Usage: $0 {on|off}"
            exit 1

esac

sudo sed -i -e "s/^$XFIND/$XREPLACE/" /etc/php/7.4/fpm/conf.d/20-xdebug.ini
if [ ! $2 ]; then
  sudo systemctl restart php7.4-fpm.service
  php-fpm7.4 -v
fi
