#!/usr/bin/env bash
set +x

# Set color code to display the proper message
ERROR="\033[1;31m"
WARNING="\033[1;33m"
SUCCESS="\033[1;32m"
CSTUDIO="\033[1;35m"
NOTE="\033[1;37m"
DIM="\033[0;37m"
NOCOLOR="\033[0m"
# Clear line from cursor to the end.
ERASE="\e[0K"

# Example usage:
# validate_env_var [var name]
function validate_env_var {
  var_name="${1:-}"
  if [ -z "${!var_name:-}" ]; then
     error_message "Not enough arguments (${2:-} missing)"
     printf "\e[44m[help] You can find the Acquia CLI documentation at https://docs.acquia.com/\n You can submit the support ticket at https://insight.acquia.com/support/tickets/new?\nPlease re-run the pipeline with all the mandatory variables\e[0m"
    exit 1
  fi
}

# Example usage:
# handle_error [message]
function handle_error {
  error_message "${1:-}"
  print_help
  exit 1
}

# Example usage:
# error_message [message]
function error_message() {
  printf  "${ERROR}❌ ${1:-}\n${NOCOLOR}"
}

function warning_message() {
    printf  "${WARNING}⚠️ ${1:-}\n${NOCOLOR}"
}

# Example usage:
# success_message [message]
function success_message() {
  printf "${SUCCESS}✓ ${1:-}\n${NOCOLOR}"
}

function info_message() {
  printf "${NOTE}ℹ️ ${1:-}\n${NOCOLOR}"
}

# Example usage:
# start_section [section_name]
function start_section() {
    set +x
    local section_name=$1
    local message=$2
    # The sleep statements are a workaround for a bug that causes output to be printed prior to the section header.
    sleep 1
    echo -e "${ERASE}section_start:`date +%s`:${section_name}[collapsed=true]\r${ERASE}\r${CSTUDIO}[Github AutoDevOps] ${message} ${NOCOLOR}\r\n"
    sleep 1
}

# Example usage:
# exit_section [section_name]
function exit_section() {
    set +x
    local section_name=$1
    echo -e "\n"
    echo -e "${ERASE}section_end:`date +%s`:$section_name\r${ERASE}\r\n"
}

# When a trap intercepts a signal, end the GitLab CI/CD output section.
# Example usage:
# trap trap_exit_section [section_name] EXIT ERR
# @see https://phoenixnap.com/kb/bash-trap-command
function trap_exit_section() {
    local command="$BASH_COMMAND" exit_code=$?
    set +x
    local section_name=$1

    exit_section "$section_name"
    if [ $exit_code != 0 ]; then
      error_message "Command [$command] exited with code [$exit_code]"
      warning_message "Expand the collapsed output section above for more detailed output."
      print_help
    fi
}

function print_help() {
    printf "\e[44m[help] You can find the Acquia CLI documentation at https://docs.acquia.com/\nYou can submit the support ticket at https://insight.acquia.com/support/tickets/new?\nPlease re-run the pipeline once the errors are resolved\n\e[0m"
}
