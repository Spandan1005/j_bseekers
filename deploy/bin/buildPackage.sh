#!/usr/bin/bash


# AG 12/4 needed to make a lot of changes to this to solve scp issues.
set -euo pipefail

if [ "$#" -ne 2 ];
then
    echo "usage: buildPackage.sh <version> <src-dir>" >&2
    exit 2
fi
#my_dir=`dirname "$0"`
#cd $my_dir
my_dir="$(cd "$(dirname "$0")" && pwd)"
cd "$my_dir"
version="$1"
#repo="$2"
src_dir="$2"
user="j_bsvc"
target_host=100.95.216.148
dest_dir="/home/ajg42/Downloads"

mkdir -p "$src_dir"
tarball="$src_dir/v$version.tar.gz"
#-C "$my_dir/../.." -- I don't think we need this for git to find repo but I have it in case we need it
git -C "$my_dir/../.." archive --format=tar.gz -o "$tarball" HEAD
sha256sum "$tarball" | awk '{print $1}' > "$tarball.sha256"
sum="$(cat "$tarball.sha256")"

echo "built $tarball"

echo "sha256 $sum"


###### this is the part where we send it to the deployment machine

scp -o BatchMode=yes -o StrictHostKeyChecking=accept-new "$tarball" "$user@$target_host:$dest_dir"
echo "sent to $user@$target_host:$dest_dir"

php "$my_dir/../lib/notify.php" "$version" "$sum"
# if [ -z "$version" ];
# then
#     echo "usage: buildPackage.sh <version> [output-dir]" >&2
#     exit 2
# fi
#
# if [ -z "$repo" ];
# then
#     repo="."
# fi

# mkdir -p "$repo"
# tarball="$repo/v$version.tar.gz"
#
# git archive --format=tar.gz -o "$tarball" HEAD
#
# sha256sum "$tarball" | awk '{print $1}' > "$tarball.sha256"
#
# echo "built $tarball"
# echo "sha256 $(cat "$tarball.sha256")"
